# EMPAQUETA ERRORES Y ACLARACIONES
"""
error_response.py
-----------------
Utilidades para empaquetar errores generados en el worker IA.

Este módulo define una función que transforma excepciones de Python en un
diccionario JSON seguro y estructurado que pueda ser enviado a PHP a través
de Redis. La estructura está pensada para que PHP nunca reciba trazas
detalladas ni información sensible, solo datos útiles para depurar.
"""

from typing import Dict


def build_error_response(error: Exception) -> Dict[str, str]:
    """
    Construye un diccionario estándar de error para respuestas del agente IA.

    Parameters
    ----------
    error : Exception
        La excepción capturada durante la ejecución del worker.

    Returns
    -------
    dict
        Estructura JSON serializable con:
          - status: siempre "error"
          - error_type: nombre de la clase de la excepción (ej: ValueError)
          - message: mensaje del error
          
    Nota sobre seguridad
    --------------------
    NO incluye tracebacks completos ni detalles internos para evitar fugas
    de información sensible hacia el front-end. Toda la traza debe quedar
    registrada en los logs del lado del worker, no en Redis.
    """
    return {
        "status": "error",
        "error_type": type(error).__name__,
        "message": str(error),
    }
