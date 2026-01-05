# SELECCIONA EL MODELO LLM APROPIADO
"""
llm_router.py
-------------
Funciones de bajo nivel para comunicarse con el LLM (Ollama) desde el
servicio de IA.

Responsabilidades:
- Cargar el *system prompt* del agente SQL desde un archivo configurable.
- Exponer una función `call_llm` que añade ese prompt de sistema y envía
  el mensaje del usuario al modelo configurado.
- Centralizar la lógica de llamada a Ollama, de forma que si cambia el
  proveedor o el modelo solo haya que tocar este módulo.

El objetivo es que el *system prompt* pueda ser modificado por el
administrador (por ejemplo, vía panel) sin tener que cambiar código.
"""

from pathlib import Path
from functools import lru_cache
from typing import Any, Dict, List
import ollama

from .config import settings


@lru_cache(maxsize=1)
def get_system_prompt() -> str:
    """
    Devuelve el *system prompt* del agente SQL, leído desde el archivo
    definido en `settings.sql_prompt_path`.
    """
    path: Path = settings.sql_prompt_path
    if not path.exists():
        raise RuntimeError(f"El archivo de prompt no existe: {path}")
    return path.read_text(encoding="utf-8")


def call_llm(
    prompt: str, 
    model: str | None = None,
    history: List[Dict[str, str]] | None = None,
    schema_text: str | None = None
) -> str:
    """
    Llama al modelo de lenguaje (Ollama) con soporte para historial.

    Parameters
    ----------
    prompt : str
        Mensaje actual del usuario.
    model : str | None
        Nombre del modelo (por defecto usa settings.model_name).
    history : List[Dict[str, str]] | None
        Historial de conversación.
    schema_text : str | None
        Texto del schema de la BD para sustituir {{SCHEMA_PLACEHOLDER}}.

    Returns
    -------
    str
        Respuesta del modelo en formato JSON.
    """
    print("### CALL_LLM USADO: llm_router.py", __file__, flush=True)
    print("### HISTORY_LEN:", 0 if history is None else len(history), flush=True)
    print("EN LLM_ROUTER")
    
    if history is None:
        history = []
    
    

    model_name = model or settings.model_name
    try:
        system_prompt = get_system_prompt()
    except Exception as e:
        print("### ERROR leyendo system prompt:", repr(e), flush=True)
        raise
    print("="*80)
    print("DEBUG: ANTES DE SUSTITUIR PLACEHOLDER")
    print(f"  '{{{{SCHEMA_PLACEHOLDER}}}}' in system_prompt: {'{{SCHEMA_PLACEHOLDER}}' in system_prompt}")
    print(f"  schema_text is None: {schema_text is None}")
    print("="*80)
    print("### PROMPT PATH:", settings.sql_prompt_path, flush=True)
    print("### PROMPT LEN :", len(system_prompt), flush=True)
    print("### SYSTEM_PROMPT_HEAD:", system_prompt[:120].replace("\n","\\n"), flush=True)
    print("### PROMPT TAIL:\n" + system_prompt[-600:], flush=True)

    
    # Sustituir placeholders
    if schema_text and "{{SCHEMA_PLACEHOLDER}}" in system_prompt:
        system_prompt = system_prompt.replace(
            "{{SCHEMA_PLACEHOLDER}}", 
            f"Esquema disponible:\n{schema_text}\n"
        )
        print("✅ Schema placeholder REEMPLAZADO")
    else:
        print("⚠️ Schema placeholder NO REEMPLAZADO")
        if "{{SCHEMA_PLACEHOLDER}}" not in system_prompt:
            print("   Razón: El placeholder no existe en el prompt")
        if not schema_text:
            print("   Razón: schema_text es None/vacío")

        
    # ✅ Construir mensajes con historial
    messages = [{"role": "system", "content": system_prompt}]
    
    # ✅ Agregar TODO el historial (ya viene limitado desde PHP)
    for entry in history:
        if isinstance(entry, dict) and "role" in entry and "content" in entry:
            content = entry.get("content", "").strip()
            role = entry.get("role", "user")
            
            # Solo roles válidos y contenido no vacío
            if content and role in ("user", "assistant"):
                messages.append({"role": role, "content": content})
    
    # ✅ Agregar mensaje actual
    messages.append({"role": "user", "content": prompt})

    # ⚠️ DEBUG: Verificar que el schema está en el prompt final
    if "ct_sales" in system_prompt and "date_sale" in system_prompt:
        print("✅ El schema SÍ está presente en el system_prompt final")
    else:
        print("❌ El schema NO está presente en el system_prompt final")
        
    print(f"System prompt length: {len(system_prompt)} chars")
    print("System prompt contiene:")
    print(f"  - 'ct_sales': {'ct_sales' in system_prompt}")
    print(f"  - 'date_sale': {'date_sale' in system_prompt}")
    print(f"  - 'ct_service_pelu': {'ct_service_pelu' in system_prompt}")
    
    # DEBUG
    print(f"[LLM] Enviando {len(messages)} mensajes al modelo {model_name}:")
    print(f"      - 1 system prompt")
    print(f"      - {len(messages)-2} mensajes de historial")
    print(f"      - 1 mensaje actual")
    for i, msg in enumerate(messages):
        role = msg.get("role", "?")
        content_preview = msg.get("content", "")[:80] + "..."
        print(f"      [{i}] {role}: {content_preview}")
    
    # ✅ Llamada a Ollama
    resp: Dict[str, Any] = ollama.chat(
        model=model_name,
        messages=messages,  # ← AQUÍ van todos los mensajes
        format="json",
        options={
            "temperature": 0,
            "num_ctx": 8192,
            "num_predict": 1024
        }
    )
    
    return resp["message"]["content"]