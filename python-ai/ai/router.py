import re

from knowledge import requires_live_menu_data, search_knowledge


PRIVATE_ORDER_PATTERNS = [
    r"\b(?:my|our)\s+orders?\b",
    r"\bwhere\s+is\s+my\s+order\b",
    r"\btrack\s+my\s+order\b",
    r"\border\s+(?:status|number|details)\b",
    r"\b(?:delivery|payment)\s+(?:status|update)\b",
    r"\b(?:order\s+ko|aking\s+order)\b",
    r"\b(?:nasaan|asan)\s+(?:na\s+)?(?:ang\s+)?(?:aking\s+)?order\b",
    r"\bstatus\s+(?:ng|sa)\s+(?:aking\s+)?order\b",
    r"\b(?:asa|diin)\s+(?:na\s+)?(?:ang\s+)?(?:akong|among)?\s*order\b",
    r"\b(?:akong|among)\s+orders?\b",
    r"\bstatus\s+sa\s+(?:akong\s+)?order\b",
    r"\b(?:unsa|unsay|kamusta)\s+(?:na\s+)?(?:ang\s+)?(?:akong|among)\s+order\b",
]


def classify_question(message: str) -> dict:
    if not isinstance(message, str) or not message.strip():
        raise ValueError("Message cannot be empty.")

    query = message.strip()
    matches = []

    if requires_live_menu_data(query):
        category = "live_menu"

    elif any(
        re.search(pattern, query, re.IGNORECASE)
        for pattern in PRIVATE_ORDER_PATTERNS
    ):
        category = "private_order"

    else:
        matches = search_knowledge(
            query,
            limit=3,
            minimum_score=1,
        )

        category = "nemchow_faq" if matches else "general"

    return {
        "category": category,
        "requires_live_data": category in {
            "live_menu",
            "private_order",
        },
        "requires_authentication": category == "private_order",
        "message": query,
        "knowledge_results": matches,
    }
