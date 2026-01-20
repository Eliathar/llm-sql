"""
Módulo: ambiguity_detector
--------------------------

Responsable de detectar si un mensaje del usuario es ambiguo o demasiado vago
para generar una consulta SQL segura.

NOTA:
Actualmente contiene implementaciones mínimas. En el futuro debería integrar
un pequeño clasificador o reglas heurísticas más avanzadas para:

 - Detectar preguntas incompletas.
 - Determinar si falta un parámetro clave (fechas, rangos, tabla objetivo…).
 - Identificar términos con múltiples posibles interpretaciones.
 - Solicitar al usuario una aclaración de forma segura.

Estas funciones se utilizan en el pipeline del LLM antes de generar SQL,
permitiendo reducir errores y evitar peticiones peligrosas.
"""


def is_ambiguous(message: str) -> bool:
    """
    Determina si un mensaje del usuario es ambiguo o incompleto.

    Esta función está diseñada para actuar como un primer filtro
    antes de enviar la consulta al LLM. Actualmente devuelve `False`
    siempre, pero puede ampliarse con reglas como:

        - Mensajes demasiado cortos ("clientes?")
        - Falta de criterios ("dame ventas")
        - Palabras con múltiples significados sin contexto
        - Peticiones sin columna, fecha o rango determinado

    Args:
        message (str):
            Texto original escrito por el usuario.

    Returns:
        bool:
            `True` si la consulta parece ambigua y requiere aclaración.
            `False` si es suficientemente clara.
    """
    # TODO: implementacion real detector de ambigüedad.
    return False


def build_clarification_question(message: str) -> str:
    """
    Genera una pregunta de aclaración cuando `is_ambiguous()` detecta ambigüedad.

    Esta función puede hacerse más inteligente en el futuro,
    por ejemplo extrayendo términos clave o sugiriendo criterios concretos:

        "¿A qué rango de fechas te refieres?"
        "¿Quieres ver clientes activos o todos?"
        "¿Con 'ventas' te refieres a servicios, productos o ambos?"

    Args:
        message (str):
            Mensaje original ambiguo escrito por el usuario.

    Returns:
        str:
            Pregunta genérica solicitando precisión adicional.
    """
    return "¿Puedes precisar mejor tu consulta?"
