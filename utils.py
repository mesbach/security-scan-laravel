import os, fnmatch, json, subprocess, shlex, sys
from typing import List, Dict, Optional, Tuple

def ensure_abs(path: str) -> str:
    return os.path.abspath(os.path.expanduser(path))

def parse_csv_like(env_value: str) -> List[str]:
    return [x.strip() for x in env_value.split(",") if x.strip()] if env_value else []

def walk_files(root: str, include_globs: List[str], exclude_dirs: List[str], max_mb: float) -> List[str]:
    root = ensure_abs(root)
    files = []
    for dirpath, dirnames, filenames in os.walk(root):
        # prune excluded dirs
        dirnames[:] = [d for d in dirnames if d not in exclude_dirs]
        for filename in filenames:
            rel = os.path.join(dirpath, filename)
            rel_low = rel.lower()
            # size filter
            if os.path.getsize(rel) > max_mb * 1024 * 1024:
                continue
            # include glob check
            include = any(fnmatch.fnmatch(rel, os.path.join(root, g)) for g in include_globs)
            if include:
                files.append(rel)
    return files

def read_text(path: str) -> str:
    try:
        with open(path, "r", encoding="utf-8", errors="ignore") as f:
            return f.read()
    except Exception as e:
        return f"[[ERROR reading file {path}: {e}]]"

def run_cmd(cmd: str, cwd: Optional[str]=None, timeout: Optional[int]=60) -> Tuple[int, str, str]:
    p = subprocess.Popen(shlex.split(cmd), cwd=cwd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
    try:
        out, err = p.communicate(timeout=timeout)
    except subprocess.TimeoutExpired:
        p.kill()
        return (124, "", "Timeout")
    return (p.returncode, out, err)

def get_routes_json(project_dir: str) -> Optional[str]:
    # Uses php artisan route:list --json
    code, out, err = run_cmd("php artisan route:list --json", cwd=project_dir, timeout=120)
    if code != 0:
        return None
    return out

def try_load_phpstan_report(project_dir: str) -> Optional[str]:
    # Look for common phpstan result files
    candidates = [
        os.path.join(project_dir, "phpstan.neon"),
        os.path.join(project_dir, "phpstan.neon.dist"),
        os.path.join(project_dir, "build", "phpstan.json"),
        os.path.join(project_dir, "phpstan.json"),
    ]
    texts = []
    for c in candidates:
        if os.path.exists(c) and os.path.isfile(c):
            texts.append(f"=== {c} ===\n" + read_text(c))
    return "\n\n".join(texts) if texts else None
