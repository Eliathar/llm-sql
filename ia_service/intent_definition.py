from typing import TypedDict, Literal

IntentType = Literal["sql_query", "report", "help"]

class IntentDef(TypedDict, total=False):
    type: IntentType
    answer: str
