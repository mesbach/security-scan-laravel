import os, sys
from dotenv import load_dotenv
from rich.console import Console
from rich.panel import Panel
from rich.markdown import Markdown

from langchain_ollama import ChatOllama, OllamaEmbeddings
from langchain_community.vectorstores import Chroma
from langchain.text_splitter import RecursiveCharacterTextSplitter
from langchain.prompts import ChatPromptTemplate
from langchain.schema import StrOutputParser

load_dotenv()
console = Console()

def env(k, d=""):
    return os.getenv(k, d)

def build_retriever():
    chroma_dir = env("CHROMA_DIR", "./chroma_db")
    ollama_base = env("OLLAMA_BASE_URL", "http://localhost:11434")
    embed_model = env("OLLAMA_EMBED", "mxbai-embed-large")
    embeddings = OllamaEmbeddings(base_url=ollama_base, model=embed_model)
    vs = Chroma(persist_directory=chroma_dir, embedding_function=embeddings)
    top_k = int(env("TOP_K", "6"))
    return vs.as_retriever(search_kwargs={"k": top_k})

def build_llm():
    ollama_base = env("OLLAMA_BASE_URL", "http://localhost:11434")
    llm_model = env("OLLAMA_LLM", "llama3.1")
    return ChatOllama(base_url=ollama_base, model=llm_model, temperature=0.2)

def make_chain():
    retriever = build_retriever()
    llm = build_llm()

    system = (
        "Kamu adalah AI code analyst yang memahami framework Laravel (routing, middleware, controller, model, policy, migration, service, Blade). "
        "Jawab dengan bahasa Indonesia yang ringkas, fokus pada file & baris relevan. "
        "Jika jawaban tidak ada di konteks, katakan tidak menemukan. "
        "Berikan saran refactor yang aman dan idiomatik Laravel bila diminta."
    )

    prompt = ChatPromptTemplate.from_messages([
        ("system", system),
        ("human", "Pertanyaan: {question}\n\n=== Konteks ===\n{context}\n\nBalasan:")
    ])

    def run(question: str):
        docs = retriever.get_relevant_documents(question)
        context = ""
        for d in docs:
            src = d.metadata.get("source", "?")
            context += f"\n--- [{src}] ---\n{d.page_content}\n"
        chain = prompt | llm | StrOutputParser()
        return chain.invoke({"question": question, "context": context})

    return run

def main():
    run = make_chain()
    if len(sys.argv) > 1:
        q = " ".join(sys.argv[1:])
        ans = run(q)
        console.print(Panel(Markdown(ans), title="Jawaban"))
        return
    console.print(Panel("Mode interaktif. Ketik pertanyaan (CTRL+C untuk keluar).", title="Laravel RAG"))
    while True:
        try:
            q = console.input("[bold cyan]?> [/bold cyan]").strip()
            if not q:
                continue
            ans = run(q)
            console.print(Panel(Markdown(ans), title="Jawaban"))
        except (KeyboardInterrupt, EOFError):
            console.print("\nBye!")
            break

if __name__ == "__main__":
    main()
