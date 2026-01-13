from __future__ import annotations

import argparse
from pathlib import Path

from .rag_admin import refresh_docs, purge_rag
from .rag_paths import DOCS_DIR


def main() -> int:
    parser = argparse.ArgumentParser(
        prog="rag_admin",
        description="Admin CLI del RAG (refresh/purge)"
    )
    sub = parser.add_subparsers(dest="cmd", required=True)

    p_refresh = sub.add_parser("refresh", help="Escanea Docs e indexa nuevos (PDFs)")
    p_refresh.add_argument(
        "--docs",
        default=str(DOCS_DIR),
        help="Ruta a la carpeta Docs (por defecto: app/storage/Docs)"
    )

    sub.add_parser("purge", help="Borra todo el RAG (meta + chunks + faiss)")

    args = parser.parse_args()

    if args.cmd == "refresh":
        result = refresh_docs(Path(args.docs))
        _print_result(result)
        return 0 if result.get("status") == "ok" else 2

    if args.cmd == "purge":
        result = purge_rag()
        _print_result(result)
        return 0

    parser.print_help()
    return 1


def _print_result(result: dict) -> None:
    print("\n=== RESULTADO ===")
    for k, v in result.items():
        print(f"{k}: {v}")


if __name__ == "__main__":
    raise SystemExit(main())
