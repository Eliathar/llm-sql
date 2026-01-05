# USA EL ESQUEMA REDUCIDO QUE ENVIA PHP
"""
schema_prompt_builder.py
------------------------

Construye una representación textual del `schema_view` recibido desde PHP
para enviarlo al LLM.

El `schema_view` procede de `SchemaService` en PHP y tiene esta estructura:

schema_view = {
    "tables": {
        "ct_client": {
            "columns": {
                "id_client": "int",
                "name": "varchar",
                ...
            }
        },
        "otra_tabla": {
            "columns": { ... }
        }
    }
}

Este módulo convierte esa estructura en un texto limpio y legible que
ayuda al LLM a entender qué columnas existen en cada tabla.  
No entrega metadatos peligrosos ni información sensible.
"""

from typing import Dict, Any


def build_prompt_schema(schema_view: Dict[str, Any]) -> str:
    """
    Construye una descripción textual del esquema de base de datos para
    que el LLM tenga contexto al generar SQL.

    Parameters
    ----------
    schema_view : dict
        Diccionario generado por PHP (SchemaService) con formato:
        {
            "tables": {
                "nombre_tabla": {
                    "columns": {
                        "nombre_columna": "tipo",
                        ...
                    }
                },
                ...
            }
        }

    Returns
    -------
    str
        Texto legible para incluir dentro del prompt enviado al LLM.
        Ejemplo:

            Esquema de base de datos disponible:
            - Tabla ct_client: columnas id (int), name (varchar), email (varchar)
            - Tabla ct_sales: columnas id (int), date_sale (date), amount (decimal)

        Si no hay tablas, devuelve un mensaje indicándolo.

    Notas
    -----
    - No incluye claves primarias, índices ni restricciones para mantener
      la superficie de ataque pequeña.
    - No muestra información sensible: solo nombres de columnas y tipos.
    - Evita metadatos internos del motor SQL.
    """
    tables = schema_view.get("tables", {})
    if not tables:
        return "No se ha proporcionado información de tablas."

    lines = ["Esquema de base de datos disponible:"]

    for table_name, info in tables.items():
        cols = info.get("columns", {})

        if not cols:
            lines.append(f"- Tabla {table_name} (sin columnas conocidas)")
            continue

        # Ejemplo: "id (int), name (varchar), email (varchar)"
        cols_desc = ", ".join(f"{col} ({dtype})" for col, dtype in cols.items())
        lines.append(f"- Tabla {table_name}: columnas {cols_desc}")

    return "\n".join(lines)

