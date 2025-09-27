import os, sys, json, click
from dotenv import load_dotenv
from rich import print
from tqdm import tqdm

from utils import ensure_abs, parse_csv_like, walk_files, read_text, get_routes_json, try_load_phpstan_report

from langchain_ollama import OllamaEmbeddings
from langchain_community.vectorstores import Chroma
from langchain.text_splitter import RecursiveCharacterTextSplitter

load_dotenv()

def env(key: str, default: str = "") -> str:
    return os.getenv(key, default)

@click.command()
@click.option("--project", "project_dir", type=str, default=None, help="Path to Laravel project")
@click.option("--fresh", is_flag=True, help="Reset Chroma index before ingest")
@click.option("--routes", is_flag=True, help="Ingest php artisan route:list --json output")
@click.option("--phpstan", "phpstan_path", type=str, default=None, help="Optional: path to phpstan report/json/neon to ingest")
def main(project_dir, fresh, routes, phpstan_path):
    project_dir = project_dir or env("PROJECT_DIR", "../your-laravel-project")
    project_dir = ensure_abs(project_dir)
    chroma_dir = ensure_abs(env("CHROMA_DIR", "./chroma_db"))
    include_globs = parse_csv_like(env("INCLUDE_GLOBS", ""))
    exclude_dirs  = parse_csv_like(env("EXCLUDE_DIRS", ""))
    chunk_size = int(env("CHUNK_SIZE", "1200"))
    chunk_overlap = int(env("CHUNK_OVERLAP", "200"))
    max_file_mb = float(env("MAX_FILE_MB", "1.5"))

    if not include_globs:
        print("[yellow]INCLUDE_GLOBS kosong. Menggunakan default minimal.[/yellow]")
        include_globs = ["**/*.php", "**/*.blade.php", "composer.json"]

    print(f"[bold]Project:[/bold] {project_dir}")
    print(f"[bold]Chroma:[/bold]  {chroma_dir}")
    print(f"[bold]Include:[/bold] {include_globs}")
    print(f"[bold]Exclude:[/bold] {exclude_dirs}")

    if fresh and os.path.exists(chroma_dir):
        import shutil
        shutil.rmtree(chroma_dir)
        print("[green]Chroma index direset.[/green]")

    # Embedding model via Ollama
    ollama_base = env("OLLAMA_BASE_URL", "http://localhost:11434")
    embed_model = env("OLLAMA_EMBED", "mxbai-embed-large")
    embeddings = OllamaEmbeddings(base_url=ollama_base, model=embed_model)

    splitter = RecursiveCharacterTextSplitter(chunk_size=chunk_size, chunk_overlap=chunk_overlap)

    # Collect documents
    file_paths = walk_files(project_dir, include_globs, exclude_dirs, max_file_mb)
    docs = []
    metadatas = []
    for p in tqdm(file_paths, desc="Reading files"):
        rel = os.path.relpath(p, project_dir)
        text = read_text(p)
        chunks = splitter.split_text(text)
        docs.extend(chunks)
        metadatas.extend([{"source": rel, "project": project_dir}] * len(chunks))

    # Optional: routes
    if routes:
        rjson = get_routes_json(project_dir)
        if rjson:
            route_text = f"php artisan route:list --json\n\n{rjson}"
            chunks = splitter.split_text(route_text)
            docs.extend(chunks)
            metadatas.extend([{"source": "__routes__", "project": project_dir}] * len(chunks))
            print("[green]Routes berhasil diingest.[/green]")
        else:
            print("[yellow]Gagal mengambil routes (artisan). Pastikan PHP/Composer/Artisan tersedia.[/yellow]")

    # Optional: phpstan
    extra = None
    if phpstan_path and os.path.exists(phpstan_path):
        extra = read_text(phpstan_path)
    else:
        extra = try_load_phpstan_report(project_dir)
    if extra:
        chunks = splitter.split_text(extra)
        docs.extend(chunks)
        metadatas.extend([{"source": "__phpstan__", "project": project_dir}] * len(chunks))
        print("[green]PHPStan/Psalm config/report ikut diindeks.[/green]")

    print(f"[bold]Total chunks:[/bold] {len(docs)}")

    # Build Chroma index
    _ = Chroma.from_texts(texts=docs, embedding=embeddings, persist_directory=chroma_dir, metadatas=metadatas)
    print("[green]Ingest selesai & tersimpan di Chroma.[/green]")

if __name__ == "__main__":
    main()
