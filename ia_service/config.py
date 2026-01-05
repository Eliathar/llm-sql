"""
settings.py
-----------
Configuración global del servicio IA (worker Python).

Este módulo define la clase `Settings`, que centraliza todos los parámetros
necesarios para que el proceso que consume Redis y llama al LLM funcione
correctamente.

El archivo se carga una única vez, y el resto del sistema accede a la misma
instancia (`settings`). Esto equivale a un pequeño "singleton" de configuración.

También define la ruta del archivo de prompt del agente SQL, lo que permite
que el administrador modifique el comportamiento del LLM sin tocar código.
"""

from dataclasses import dataclass
from pathlib import Path

# BASE_DIR = carpeta raíz del proyecto → llm-sql/
BASE_DIR = Path(__file__).resolve().parent.parent

# Ruta al directorio app/
APP_DIR = BASE_DIR / "app"

# Ruta a app/storage/prompts/
PROMPTS_DIR = APP_DIR / "storage" / "prompts"


@dataclass
class Settings:
    """
    Configuración general del servicio IA.

    Atributos
    ---------
    redis_host : str
        Dirección del servidor Redis donde se envían y reciben tareas.
    redis_port : int
        Puerto TCP donde escucha Redis (normalmente 6379).
    request_queue : str
        Nombre de la cola Redis donde PHP coloca peticiones del usuario.
    response_queue : str
        Cola Redis donde el worker Python escribe las respuestas para PHP.
    model_name : str
        Nombre del modelo LLM utilizado (Ollama u OpenAI). Ej: 'llama3'.

    sql_prompt_path : Path
        Ruta absoluta al archivo de prompt del agente SQL. Este archivo
        permite redefinir el comportamiento del modelo sin modificar el código.
        Ejemplo de contenido: instrucciones para generar SQL segura.
    """

    # Configuración de Redis
    redis_host: str = "127.0.0.1"
    redis_port: int = 6379

    # Nombres de colas
    request_queue: str = "ai_requests"
    response_queue: str = "ai_responses"

    # Modelo LLM por defecto
    model_name: str = "qwen2.5-coder:7b"

    # Prompt del agente SQL (se carga desde archivo externo editable por el admin)
    sql_prompt_path: Path = PROMPTS_DIR / "sql_agent_prompt.txt"


# Instancia global de configuración utilizada por todo el sistema
settings = Settings()
