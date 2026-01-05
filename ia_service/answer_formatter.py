def build_answer_template(message: str, sql: str) -> str:
    # 1. Validación robusta: Si sql es None o no es string, salimos de inmediato
    if sql is None or not isinstance(sql, str) or not sql.strip():
        return "He obtenido resultados, pero necesito reformular la consulta. ¿Puedes especificar un poco más?"

    """
    Intenta generar una plantilla de respuesta útil basada en la SQL.
    Para consultas simples (1 columna), crea automáticamente un placeholder {{col}}.

    Ejemplo:
        SQL: SELECT name FROM ct_client ...
        → "El valor de name es {{name}}."

    Si no se reconoce el patrón, se devuelve un mensaje genérico.
    """

    # Ahora es seguro usar .lower()
    sql_lower = sql.lower()

    # 2) Extraer columnas con regex
    import re
    m = re.search(r"select\s+([a-zA-Z0-9_]+)\s+from", sql_lower)
    if m:
        col = m.group(1)
        return f"El valor de {col} es {{{{{col}}}}}."

    return "Consulta ejecutada correctamente."


