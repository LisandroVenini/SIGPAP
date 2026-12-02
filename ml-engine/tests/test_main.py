"""Unit tests for the CLI dispatcher, run in-process so coverage tracks them."""

from __future__ import annotations

import io
import json

import pytest

import main


def ejecutar_en_proceso(monkeypatch: pytest.MonkeyPatch, entrada: str) -> tuple[int, str, str]:
    salida = io.StringIO()
    errores = io.StringIO()
    monkeypatch.setattr("sys.stdin", io.StringIO(entrada))
    monkeypatch.setattr("sys.stdout", salida)
    monkeypatch.setattr("sys.stderr", errores)

    codigo = main.main()

    return codigo, salida.getvalue(), errores.getvalue()


def test_a_known_operation_returns_an_ok_response(monkeypatch):
    # Arrange
    solicitud = json.dumps(
        {
            "operacion": "resolver_disponibilidad",
            "datos": {
                "cantidad_disponible": 10,
                "precio_unitario": 100,
                "fecha_prometida": "2026-11-10",
            },
        }
    )

    # Act
    codigo, salida, errores = ejecutar_en_proceso(monkeypatch, solicitud)

    # Assert
    respuesta = json.loads(salida)
    assert codigo == 0
    assert respuesta["estado"] == "ok"
    assert "resultado" in respuesta
    assert errores == ""


def test_an_unknown_operation_is_a_protocol_error_without_retry(monkeypatch):
    # Arrange
    solicitud = json.dumps({"operacion": "borrar_todo", "datos": {}})

    # Act
    codigo, salida, _ = ejecutar_en_proceso(monkeypatch, solicitud)

    # Assert
    assert codigo == 0
    assert json.loads(salida) == {
        "estado": "error",
        "codigo": "operacion_desconocida",
        "mensaje": "unknown operation: borrar_todo",
    }


def test_a_domain_error_is_reported_as_an_error_response(monkeypatch):
    # Arrange
    solicitud = json.dumps(
        {
            "operacion": "resolver_disponibilidad",
            "datos": {"cantidad_disponible": -1, "precio_unitario": 100},
        }
    )

    # Act
    codigo, salida, _ = ejecutar_en_proceso(monkeypatch, solicitud)

    # Assert
    respuesta = json.loads(salida)
    assert codigo == 0
    assert respuesta["estado"] == "error"
    assert respuesta["codigo"] == "cantidad_invalida"


def test_an_unexpected_crash_exits_non_zero_and_writes_to_stderr(monkeypatch):
    # Arrange
    def falla(_datos):
        raise RuntimeError("boom")

    monkeypatch.setitem(main.OPERACIONES, "predecir_trr", falla)
    solicitud = json.dumps({"operacion": "predecir_trr", "datos": {}})

    # Act
    codigo, salida, errores = ejecutar_en_proceso(monkeypatch, solicitud)

    # Assert
    assert codigo == 1
    assert salida == ""
    assert errores == "RuntimeError: boom\n"
