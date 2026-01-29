# En rag_orchestrator.py o nuevo archivo rag_ask.py

from .rag_query import query_rag
from .rag_llm import generate_answer


def ask(user_query: str, top_k: int = 3) -> dict:
    """
    Función principal para hacer preguntas al RAG.
    
    Args:
        user_query: Pregunta del usuario
        top_k: Número de chunks a recuperar
    
    Returns:
        Dict con answer, sources, y metadatos
    """
    
    # 1) Buscar chunks relevantes
    chunks = query_rag(user_query, top_k=top_k)
    
    if not chunks:
        return {
            "answer": "No encontré información relevante en los documentos.",
            "sources": [],
            "chunks_found": 0
        }
    
    # 2) Generar respuesta con Phi-3
    result = generate_answer(user_query, chunks)
    result["chunks_found"] = len(chunks)
    
    return result