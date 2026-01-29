# Obtiene la peticion y ejecuta el flujo de IA correspondiente
"""
worker.py
------------------------------

Worker principal del servicio de IA.

Este proceso se ejecuta en segundo plano y actúa como puente entre:

    PHP  →  Redis (cola de peticiones) →  ESTE WORKER →  LLM → Redis → PHP

FUNCIONAMIENTO GENERAL
----------------------
1. PHP envía un mensaje JSON a la cola Redis `ai_requests`.
2. Este worker lo recibe mediante BLPOP (bloqueante).
3. Extrae:
      - message: texto de la pregunta del usuario
      - schema_view: estructura tabular de la BD enviada por PHP
4. Determina la intención del usuario (query/report/help).
5. Detecta si la pregunta es ambigua.
6. Si no es ambigua, genera la sentencia SQL usando el LLM.
7. Construye una plantilla de respuesta para que PHP muestre el resultado.
8. Maneja errores y devuelve un JSON siempre en formato estable.
9. Publica la respuesta en la cola Redis `ai_responses`.

NUNCA ejecuta SQL, ni toca la base de datos directamente.
Toda ejecución ocurre en PHP, donde el SQL es validado por SQLGuardService.

Este diseño garantiza seguridad y separación de responsabilidades.
"""

import json
import redis
from .config import settings
from .intent_classifier import classify_intent
from .ambiguity_detector import is_ambiguous, build_clarification_question
from .sql_generator import generate_sql
from .error_handler import build_error_response
from .answer_formatter import build_answer_template
from .intent_definition import IntentDef
from .rag_meta_store import init_db
from .rag_service import answer_help


def wait_redis(r, tries=60, sleep_s=1):
    for i in range(tries):
        try:
            r.ping()
            return
        except redis.exceptions.ConnectionError:
            print(f"Redis no disponible (intento {i+1}/{tries})...", flush=True)
            time.sleep(sleep_s)
    raise RuntimeError("Redis no disponible tras esperar.")

def main() -> None:
    r = redis.Redis(
        host=settings.redis_host,
        port=settings.redis_port,
        decode_responses=True
    )
    init_db()

    print("Worker IA escuchando en cola:", settings.request_queue)

    while True:
        print("WORKER VERSION:", __file__)

        _, raw = r.blpop(settings.request_queue)

        try:
            payload = json.loads(raw)
            message = payload.get("question", "")
            schema_view = payload.get("schema_view", {})
            print("WORKER INTENT_CLASSIFIER:", classify_intent(message))


            # Extraer el Historial de la Conversacion
            history = payload.get("history", [])

            """
            # --- DEBUG: Verifica que el historial se recibe correctamente
            if history:
                 print(f"DEBUG WORKER: Historial recibido con {len(history)} entradas.")
            # --- DEBUG HISTORIAL (temporal) ---
            try:
                print("DEBUG WORKER: history type =", type(history).__name__)
                print("DEBUG WORKER: history len  =", len(history) if isinstance(history, list) else "N/A")

                if isinstance(history, list) and history:
                    # Muestra solo las últimas 5 entradas para no saturar logs
                    tail = history[-5:]
                    print("DEBUG WORKER: history tail (last 5):")
                    print(json.dumps(tail, ensure_ascii=False, indent=2))

                    # Extra: muestra roles/preview de contenido
                    for i, h in enumerate(tail, 1):
                        role = h.get("role", "?") if isinstance(h, dict) else "?"
                        content = h.get("content", "") if isinstance(h, dict) else str(h)
                        content_preview = (content[:120] + "…") if len(content) > 120 else content
                        print(f"  - {i}) role={role} content_preview={content_preview!r}")
                else:
                    print("DEBUG WORKER: history vacío o no es lista.")
            except Exception as e:
                print("DEBUG WORKER: error imprimiendo history:", repr(e))
            # --- FIN DEBUG HISTORIAL ---

            # ----------------------------------------------------------------------
            """

           
            if message.strip().lower().startswith("/help"):
                intent_type = "help"
            else:
                intent: IntentDef = classify_intent(message)
                intent_type = intent["type"]

            # Ambigüedad SOLO si vamos a SQL/report
            if intent_type in ("sql_query", "report") and is_ambiguous(message):
                response = {
                    "status": "ok",
                    "type": "clarification",
                    "question": build_clarification_question(message),
                    "intent": intent_type,
                }
            else:
                match intent_type:

                    case "sql_query" | "report":
                        print("Generate_SQL finicializando:")
                        llm_raw = generate_sql(message, schema_view, history)
                        print("DEBUG LLM_RAW (first 500):", llm_raw[:500] if isinstance(llm_raw, str) else llm_raw)
                        print("Generate_SQL finalizado:")

                        try:
                            llm_json = json.loads(llm_raw)
                            print("En try llm_json =", llm_json)
                        except Exception:
                            print("en except de llm_json")
                            raise RuntimeError(f"El LLM devolvió JSON inválido: {llm_raw}")

                        # Extraer SQL y validar ANTES de usarla
                        print("Extrayendo SQL de llm_json")
                        sql = llm_json.get("sql")
                        print("SQL extraído:", sql)
                        '''
                        if not isinstance(sql, str) or not sql.strip():
                            # devolver un "clarification" o un error controlado
                            raise RuntimeError(
                                f"El LLM no devolvió 'sql' válida. Respuesta LLM: {llm_json}"
                            )
                        '''

                        if not isinstance(sql, str) or not sql.strip():
                            # Fallback: el LLM te está diciendo que NO era SQL
                            print("llm_json sin SQL válido, comprobando tipo...")
                            llm_type = llm_json.get("type")
                            print("llm_type extraído:", llm_type)
                            if llm_type == "help":
                                print("Llamando a answer_help por llm_type help")
                                response = answer_help(message, top_k=3)
                                # importante: sal del case
                                print("saliendo de case por help")
                            else:
                                # Si no viene type claro, mejor degradar a help antes que romper
                                print("Degradando a help por falta de SQL")
                                response = {
                                    "status": "ok",
                                    "type": "help",
                                    "answer": (llm_json.get("answer_template") or "").strip() or "No puedo generar SQL para esa pregunta."
                                }
                                print("saliendo de case por degradacion a help")
                        else:
                            sql = sql.strip()

                            # Plantilla: si no viene, la construimos (AHORA sql es string seguro)
                            answer_template = llm_json.get("answer_template")
                            if not isinstance(answer_template, str) or not answer_template.strip():
                                answer_template = build_answer_template(message, sql)

                            response = {
                                "status": "ok",
                                "type": "sql_query",
                                "intent": intent_type,
                                "sql": sql,
                                "answer_template": answer_template
                            }


                    case "help":
                        # Caso: peticion ayuda documentacion
                        '''
                        response = {
                            "status": "ok",
                            "type": "help",
                            "answer":"Petición de ayuda.",
                        }
                        '''

                        # Llamar a rag_service.answer_help cuando este implementado
                        response = answer_help(message, top_k=3)
                     

                    case _:
                        raise RuntimeError(f"Intención desconocida: {intent_type}")  
            

        except Exception as exc:
            import traceback
            tb = traceback.format_exc()

            # a consola (stderr suele verse mejor)
            print("=== WORKER EXCEPTION TRACEBACK ===", flush=True)
            print(tb, flush=True)
            print("=== END TRACEBACK ===", flush=True)

            response = build_error_response(exc)
            response["traceback"] = tb  # SOLO DEBUG, luego quitar


        r.rpush(settings.response_queue, json.dumps(response, ensure_ascii=False))


if __name__ == "__main__":
    main()
