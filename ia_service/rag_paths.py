from pathlib import Path

# Root del repo: llm-sql/
ROOT = Path(__file__).resolve().parents[1]
DEFAULT_RAG_PROMPT_PATH = (
    Path(__file__).resolve().parent.parent
    / "app" / "storage" / "prompts" / "rag_prompt.txt"
)

DOCS_DIR = ROOT / "app" / "storage" / "Docs"
RAG_DIR  = ROOT / "app" / "storage" / "rag"

META_DB_PATH     = RAG_DIR / "meta.sqlite"
CHUNKS_DB_PATH   = RAG_DIR / "chunks.sqlite"
FAISS_INDEX_PATH = RAG_DIR / "faiss.index"


DOCS_DIR.mkdir(parents=True, exist_ok=True)
RAG_DIR.mkdir(parents=True, exist_ok=True)
