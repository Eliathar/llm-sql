from typing import TypedDict, Literal

IntentType = Literal["sql_query", "report", "help", "chatbot"]

class IntentDef(TypedDict, total=False):
    type: IntentType
    answer: str
