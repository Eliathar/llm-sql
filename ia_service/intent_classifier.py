# DETERMINA EL TIPO DE PREGUNTA SQL/AYUDA
"""
intent_classifier.py
--------------------
Clasificador simple de intención para mensajes enviados al agente IA.

Actualmente distingue entre:
 - query  → consultas normales a la base de datos
 - report → solicitudes de informes/tablas extendidas
 - help   → peticiones de ayuda (reservado para futura implementación)

El clasificador es deliberadamente sencillo: se basa en palabras clave
contenidas en el mensaje. No usa modelos IA para evitar coste y latencia,
y porque este tipo de clasificación suele funcionar bien en entornos de
dominio cerrado (consultas empresariales repetitivas).
"""

#from typing import Literal, TypedDict
from .intent_definition import IntentDef



# Tipos reconocidos por el sistema
#IntentType = Literal["sql_query", "report", "help", "chatbot"]

# Palabras clave que indican intención de informe
REPORT_KEYWORDS = [
    "informe",
    "reporte",
    "report",
    "listado detallado",
]

# Palabras clave para peticiones de ayuda
HELP_KEYWORDS = [
    "ayuda",
    "qué puedo preguntar",
    "que puedo preguntar",
    "como funciona",
    "cómo funciona",
]

# Palabras clave para peticiones de tipo chatbot/conversacion
CHATBOT_KEYWORDS = [
    "hola",
    "buenos días",
    "buenos dias",
    "buenas tardes",
    "buenas noches",
    "gracias",
    "adiós",
    "adios",
    "chatear",
    "charlar",
    "hey",
    "hello",
    "hi",
    "ey"
]


def classify_intent(message: str) -> IntentDef:
    """
    Clasifica un mensaje del usuario para indicar cómo debe procesarlo el
    agente LLM-SQL.

    Parameters
    ----------
    message : str
        Texto libre ingresado por el usuario.

    Returns
    -------
    IntentType
        - "report" si detecta solicitud explícita de informe.
        - "help"   si detecta solicitud de ayuda o instrucciones.
        - "query"  en cualquier otro caso.

    Notas
    -----
    - La clasificación se basa en coincidencia de palabras clave y NO depende
      del idioma configurado en el sistema. Se puede extender fácilmente.
    - El retorno "help" aún no se usa en PHP, pero está preparado para futuras
      funcionalidades (mostrar guía, ejemplos, restricciones, etc.).
    """
    text = (message or "").strip().lower()


    # 1) Detección de informes
    for kw in REPORT_KEYWORDS:
        if kw in text:
            return {"type": "report"}

    # 2) Detección de ayuda
    for kw in HELP_KEYWORDS:
        if kw in text:
            return {"type": "help"} 

    # 3) Detección de conversacion/charla
    for kw in CHATBOT_KEYWORDS:
        if kw in text:
            return {"type": "chatbot"}

    # 4) Caso por defecto → consulta
    return {"type": "sql_query"}

