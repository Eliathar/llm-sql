#!/usr/bin/env python3
"""
test_worker.py - Prueba manual del worker sin Redis
"""

import json
from ia_service.sql_generator import generate_sql
from ia_service.intent_classifier import classify_intent
from ia_service.ambiguity_detector import is_ambiguous

# Esquema de prueba simplificado
schema_view = {
    "tables": {
        "ct_client": {
            "columns": {
                "id": "int",
                "name": "varchar",
                "email": "varchar",
                "ciudad": "varchar"
            }
        }
    }
}

# Pregunta de prueba
message = "cual es el nombre mas comun de los clientes?"

print("=" * 60)
print("🧪 TEST MANUAL DEL WORKER")
print("=" * 60)
print(f"\n📩 PREGUNTA: {message}\n")

try:
    # 1. Clasificar intención
    intent = classify_intent(message)
    print(f"🎯 INTENT: {intent}")
    
    # 2. Detectar ambigüedad
    if is_ambiguous(message):
        print(f"❓ AMBIGÜEDAD DETECTADA")
    else:
        print(f"✅ Sin ambigüedad")
    
    # 3. Generar SQL
    print(f"\n🤖 Llamando al LLM...\n")
    llm_raw = generate_sql(message, schema_view)
    
    print(f"📝 RESPUESTA CRUDA DEL LLM:")
    print(llm_raw)
    print(f"\n{'='*60}\n")
    
    # 4. Parsear JSON
    try:
        llm_json = json.loads(llm_raw)
        print(f"✅ JSON VÁLIDO\n")
        print(json.dumps(llm_json, indent=2, ensure_ascii=False))
        
        # Validar campos
        if "sql" in llm_json:
            print(f"\n✅ Campo 'sql' presente: {llm_json['sql']}")
        else:
            print(f"\n❌ Falta campo 'sql'")
        
        if "answer_template" in llm_json:
            print(f"✅ Campo 'answer_template' presente: {llm_json['answer_template']}")
        else:
            print(f"❌ Falta campo 'answer_template'")
            
    except json.JSONDecodeError as e:
        print(f"\n❌ ERROR: JSON INVÁLIDO")
        print(f"Error: {e}")

except Exception as e:
    print(f"\n❌ EXCEPCIÓN:")
    print(f"Tipo: {type(e).__name__}")
    print(f"Mensaje: {e}")
    
    import traceback
    print(f"\n{traceback.format_exc()}")

print(f"\n{'='*60}")
print("🏁 TEST FINALIZADO")
print("=" * 60)