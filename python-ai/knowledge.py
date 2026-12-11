import json
import re
from pathlib import Path


PROJECT_ROOT = Path(__file__).resolve().parent.parent
KNOWLEDGE_FILE = (
    PROJECT_ROOT / "resources" / "data" / "nemchow_knowledge.jsonl"
)


def load_knowledge() -> list[dict]:
    if not KNOWLEDGE_FILE.is_file():
        raise FileNotFoundError(
            f"NEMChow knowledge file not found: {KNOWLEDGE_FILE}"
        )

    records = []
    seen_ids = set()

    with KNOWLEDGE_FILE.open("r", encoding="utf-8") as file:
        for line_number, line in enumerate(file, start=1):
            if not line.strip():
                continue

            try:
                record = json.loads(line)
            except json.JSONDecodeError as exc:
                raise ValueError(
                    f"Invalid JSON on line {line_number}: {exc}"
                ) from exc

            if not isinstance(record, dict):
                raise ValueError(
                    f"Line {line_number} must contain a JSON object."
                )

            for field in ("id", "question", "content"):
                if (
                    not isinstance(record.get(field), str)
                    or not record[field].strip()
                ):
                    raise ValueError(
                        f"Missing or invalid '{field}' on line {line_number}."
                    )

            record_id = record["id"]

            if record_id in seen_ids:
                raise ValueError(
                    f"Duplicate knowledge ID '{record_id}'."
                )

            seen_ids.add(record_id)
            records.append(record)

    return records


def tokenize(value: str) -> set[str]:
    stop_words = {
        "a", "an", "and", "are", "can", "do", "does", "for",
        "from", "how", "i", "in", "is", "it", "me", "my",
        "of", "on", "or", "the", "to", "what", "when",
        "where", "which", "why", "with", "you", "your",
    }

    words = re.findall(r"[a-z0-9]+", value.lower())

    return {
        word for word in words
        if len(word) > 1 and word not in stop_words
    }


def detect_intents(query: str) -> dict[str, int]:
    words = tokenize(query)
    boosts = {}

    # Specific intents take priority over generic word overlap.
    if words.intersection({"track", "tracking", "progress", "status"}):
        boosts["track-orders"] = 15

    if words.intersection({"cart", "basket"}):
        boosts["add-to-cart"] = 15

    if (
        {"multiple", "stores"}.issubset(words)
        or {"more", "one", "store"}.issubset(words)
    ):
        boosts["multi-store-orders"] = 18

    if (
        {"order", "food"}.issubset(words)
        or {"place", "order"}.issubset(words)
        or "ordering" in words
    ):
        boosts["add-to-cart"] = max(
            boosts.get("add-to-cart", 0), 12
        )
        boosts["browse-stores"] = max(
            boosts.get("browse-stores", 0), 4
        )

    if "checkout" in words:
        boosts["checkout-required-information"] = 15

    return boosts



def requires_live_menu_data(query: str) -> bool:
    patterns = [
        r"\bwhat\s+(?:food|foods|items?|dishes?)\b",
        r"\bwhich\s+(?:food|foods|items?|dishes?)\b",
        r"\bwhat\s+is\s+available\b",
        r"\b(?:currently|right now)\s+(?:available|in stock)\b",
        r"\b(?:available|in stock)\s+(?:now|currently)\b",
        r"\b(?:show|list)\s+(?:me\s+)?(?:available|in-stock)\s+(?:food|items?)\b",
        r"\b(?:price|prices|cost|how much)\b.*\b(?:menu|food|item|dish)\b",
        r"\b(?:anong|ano\s+ang)\s+(?:mga\s+)?(?:pagkain|ulam|menu)\b",
        r"\b(?:unsa|unsay)\s+(?:mga\s+)?(?:pagkaon|ulam|menu)\b",
        r"\b(?:naa|aduna)\s+(?:ba\s+)?(?:mga\s+)?(?:pagkaon|ulam)\b",
        r"\b(?:pila|tagpila)\b.*\b(?:pagkain|pagkaon|ulam|menu|items?)\b",
        r"\bpresyo\b.*\b(?:pagkain|pagkaon|ulam|menu|items?)\b",
        r"\b(?:naa|available)\b.*\b(?:karon|karun|ron)\b.*\b(?:pagkaon|ulam|food|items?)\b",
    ]

    return any(
        re.search(pattern, query, re.IGNORECASE)
        for pattern in patterns
    )

def search_knowledge(
    query: str,
    limit: int = 3,
    minimum_score: int = 1,
) -> list[dict]:
    if not isinstance(query, str) or not query.strip():
        return []

    if limit < 1:
        return []

    # Current inventory and availability must come from Laravel live data.
    if requires_live_menu_data(query):
        return []

    query_words = tokenize(query)

    if not query_words:
        return []

    intent_boosts = detect_intents(query)
    results = []

    for record in load_knowledge():
        question_words = tokenize(record["question"])
        content_words = tokenize(record["content"])

        question_matches = query_words & question_words
        content_matches = query_words & content_words

        keyword_score = (
            len(question_matches) * 3
            + len(content_matches)
        )

        intent_score = intent_boosts.get(record["id"], 0)
        score = keyword_score + intent_score

        if score >= minimum_score:
            results.append({
                "id": record["id"],
                "question": record["question"],
                "content": record["content"],
                "score": score,
            })

    results.sort(
        key=lambda item: (-item["score"], item["id"])
    )

    return results[:limit]
