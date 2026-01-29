from ia_service.rag_service import answer_help

# purgar si se ha modificado algo smoke = chunks, complete = salida phi3
'''
python -m ia_service.rag_admin_cli purge
python -m ia_service.rag_admin_cli refresh
python -m ia_service.rag_smoke_test
python3 -m ia_service.test_complete_rag
'''


print(answer_help("que tdebo hacer para que el pelo crezca mas rapido?", top_k=2))
