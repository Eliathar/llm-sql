# rag_llm.py
from pathlib import Path
import requests
from typing import List, Dict, Any
from .rag_paths import DEFAULT_RAG_PROMPT_PATH

FALLBACK_PROMPT = (
    "Eres un asistente RAG. Responde usando SOLO el CONTEXTO.\n\n"
    "CONTEXTO:\n{context}\n\n"
    "PREGUNTA:\n{question}\n\n"
    "Si no hay respuesta en el contexto, di: \"No tengo información suficiente para responder\".\n"
    "RESPUESTA:"
)

def load_prompt_template(prompt_path: Path = DEFAULT_RAG_PROMPT_PATH) -> str:
    try:
        txt = prompt_path.read_text(encoding="utf-8")
        txt = txt.strip()
        return txt if txt else FALLBACK_PROMPT
    except Exception:
        return FALLBACK_PROMPT

def build_context(context_chunks: List[Dict[str, Any]]) -> str:
    parts = []
    for i, ch in enumerate(context_chunks, 1):
        page = ch.get("page")
        page_info = f"(página {page})" if page else ""
        parts.append(f"[Documento {i}: {ch.get('doc_key', 'unknown')} {page_info}]\n{ch.get('text','')}")
    return "\n\n---\n\n".join(parts)

def generate_answer(
    user_query: str,
    context_chunks: List[Dict[str, Any]],
    prompt_path: Path = DEFAULT_RAG_PROMPT_PATH,
) -> Dict[str, Any]:

    if not context_chunks:
        return {
            "answer": "No tengo información suficiente para responder",
            "sources": [],
            "model_used": "phi3",
            "chunks_used": 0
        }

    context = build_context(context_chunks)
    template = load_prompt_template(prompt_path)

    # OJO: el txt debe contener {context} y {question}
    try:
        prompt = template.format(context=context, question=user_query)
    except KeyError as e:
        return {
            "answer": f"Error en rag_prompt.txt: falta placeholder {str(e)}",
            "sources": [],
            "model_used": "phi3",
            "chunks_used": len(context_chunks),
            "error": "BAD_PROMPT_TEMPLATE"
        }

    sources = [
        {"doc": c.get("doc_key"), "page": c.get("page"), "score": round(float(c.get("score", 0.0)), 3)}
        for c in context_chunks
    ]

    try:
        r = requests.post(
            "http://localhost:11434/api/generate",
            json={
                "model": "phi3",
                "prompt": prompt,
                "stream": False,
                "options": {"temperature": 0.3, "top_p": 0.9, "num_predict": 512},
            },
            timeout=60,
        )

        if r.status_code != 200:
            return {
                "answer": "Error al generar respuesta",
                "sources": sources,
                "model_used": "phi3",
                "chunks_used": len(context_chunks),
                "error": f"HTTP {r.status_code}: {r.text[:300]}",
            }

        data = r.json()
        answer = (data.get("response") or "").strip() or "No tengo información suficiente para responder"

        return {
            "answer": answer,
            "sources": sources,
            "model_used": "phi3",
            "chunks_used": len(context_chunks)
        }

    except Exception as e:
        return {
            "answer": f"Error al conectar con Phi-3: {str(e)}",
            "sources": sources,
            "model_used": "phi3",
            "chunks_used": len(context_chunks),
            "error": str(e),
        }
