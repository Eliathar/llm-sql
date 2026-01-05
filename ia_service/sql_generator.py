# GENERA LA CONSULTA SQL A PARTIR DE LA PREGUNTA DEL USUARIO Y EL ESQUEMA
"""
sql_agent.py
------------

Módulo encargado de solicitar al LLM que genere una sentencia SQL SELECT
a partir de una pregunta del usuario y el esquema de base de datos disponible.

La función principal `generate_sql()`:
- Construye un prompt seguro y estricto.
- Incluye el esquema proveniente de PHP (schema_view).
- Exige que el LLM devuelva únicamente una sentencia SQL SELECT válida.
- No permite explicaciones, comentarios ni texto adicional.

Este módulo es uno de los puntos críticos de seguridad: cualquier SQL generada
aquí será validada posteriormente en PHP por SQLGuardService antes de ejecutarse.
"""

from typing import Dict, Any
from .llm_router import call_llm
from .schema_inspector import build_prompt_schema


def generate_sql(message: str, schema_view: Dict[str, Any], history = None) -> str:
    """
    Genera una sentencia SQL SELECT usando el LLM con contexto del historial.

    Parameters
    ----------
    message : str
        Texto de la pregunta del usuario (ej. "Dame los clientes de Madrid").
    schema_view : dict
        Estructura generada por PHP con el formato:
        {
            "tables": {
                "nombre_tabla": {
                    "columns": { "columna": "tipo", ... }
                }
            }
        }
    history : list, opcional
        Historial de conversación para contexto.

    Returns
    -------
    str
        JSON con la SQL generada y answer_template.
    """
    print("dentro de Generate_SQL")
    if history is None:
        history = []
    
    print("HISTORY EN GENERATE_SQL:", history)

    # Convertimos el esquema en un texto legible para el LLM
    schema_txt = build_prompt_schema(schema_view)
    print("SCHEMA_TXT EN GENERATE_SQL:", schema_txt)
    
    # Llamar al LLM pasando el schema y el historial
    raw = call_llm(
        prompt=message,
        history=history,
        schema_text=schema_txt
    )
    print("RAW EN GENERATE_SQL:", raw)

    return raw.strip()


def load_prompt_template(filename: str) -> str:
    """
    Carga un archivo de plantilla de prompt.
    """
    import os
    
    # Ajustar la ruta según estructura del proyecto
    prompts_dir = os.path.join(os.path.dirname(__file__), "prompts")
    filepath = os.path.join(prompts_dir, filename)
    
    try:
        with open(filepath, "r", encoding="utf-8") as f:
            return f.read()
    except FileNotFoundError:
        # Fallback a un prompt básico si no encuentra el archivo
        return (
            "Eres un asistente SQL.\n"
            "{{SCHEMA_PLACEHOLDER}}\n"
            "Genera consultas SELECT seguras."
        )
