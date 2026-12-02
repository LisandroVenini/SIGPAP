"""Boundary-value and invalid-input tests for the engine's validations."""

from __future__ import annotations

import pytest

from engine.disponibilidad import ESCENARIO_SIN_STOCK, resolver
from engine.entrenamiento import entrenar
from engine.protocol import ErrorDeDominio, ErrorDeProtocolo, leer_solicitud
from engine.settings import ruta_modelo_trr
from engine.trr import construir_muestras
from tests.test_trr import TIEMPO_POR_UNIDAD, muestras


@pytest.mark.parametrize("tiempo", [0, -0.5])
def test_samples_reject_a_non_positive_time_per_unit(tiempo):
    # Arrange
    crudas = muestras(48)

    # Act / Assert
    with pytest.raises(ErrorDeDominio) as error:
        construir_muestras(crudas, tiempo, 480)

    assert error.value.codigo == "tiempo_por_unidad_invalido"


def test_samples_accept_the_smallest_positive_time_per_unit():
    # Arrange
    crudas = muestras(48)

    # Act
    frame = construir_muestras(crudas, 0.01, 480)

    # Assert
    assert len(frame) == 1


def test_a_sample_that_is_not_an_object_is_rejected():
    # Arrange
    crudas = ["2026-11-02"]

    # Act / Assert
    with pytest.raises(ErrorDeDominio) as error:
        construir_muestras(crudas, TIEMPO_POR_UNIDAD, 480)

    assert error.value.codigo == "muestra_invalida"


def test_a_sample_with_its_own_non_positive_time_per_unit_is_rejected():
    # Arrange
    crudas = [{"fecha": "2026-11-02", "cantidad_conformada": 40, "tiempo_por_unidad": 0}]

    # Act / Assert
    with pytest.raises(ErrorDeDominio) as error:
        construir_muestras(crudas, TIEMPO_POR_UNIDAD, 480)

    assert error.value.codigo == "tiempo_por_unidad_invalido"


@pytest.mark.parametrize(
    ("datos", "codigo"),
    [
        ({"cantidad_disponible": -0.01, "precio_unitario": 100}, "cantidad_invalida"),
        ({"cantidad_disponible": 10, "precio_unitario": 0}, "precio_invalido"),
        ({"cantidad_disponible": 10, "precio_unitario": 100, "umbral": -0.01}, "umbral_invalido"),
    ],
)
def test_availability_rejects_values_just_outside_their_range(datos, codigo):
    # Act / Assert
    with pytest.raises(ErrorDeDominio) as error:
        resolver(datos)

    assert error.value.codigo == codigo


def test_availability_accepts_the_lower_bounds():
    # Arrange
    datos = {
        "cantidad_disponible": 0,
        "precio_unitario": 0.01,
        "umbral": 0,
        "fecha_prometida": "2026-11-10",
    }

    # Act
    resultado = resolver(datos)

    # Assert
    assert resultado["escenario"] == ESCENARIO_SIN_STOCK
    assert resultado["motivos"] == ["sin_stock"]


@pytest.mark.parametrize(
    ("texto", "codigo"),
    [
        ("{not json", "json_invalido"),
        ("[1, 2]", "solicitud_invalida"),
        ('{"operacion": "  "}', "operacion_invalida"),
        ('{"operacion": "entrenar", "datos": []}', "datos_invalidos"),
    ],
)
def test_malformed_requests_are_protocol_errors(texto, codigo):
    # Act / Assert
    with pytest.raises(ErrorDeProtocolo) as error:
        leer_solicitud(texto)

    assert error.value.codigo == codigo


def datos_entrenamiento() -> dict:
    return {
        "etapa_id": 9,
        "tiempo_por_unidad": TIEMPO_POR_UNIDAD,
        "muestras": muestras(48, 43.2, 38.4, 33.6),
    }


def test_training_ignores_a_corrupt_previous_artifact():
    # Arrange
    ruta = ruta_modelo_trr(9)
    ruta.parent.mkdir(parents=True, exist_ok=True)
    ruta.write_bytes(b"not a joblib artifact")

    # Act
    resultado = entrenar(datos_entrenamiento())

    # Assert
    assert resultado["metricas_anteriores"] is None
    assert resultado["delta"] == {"r2": None, "mae": None}
    assert resultado["guardado"] is True


def test_training_leaves_the_delta_empty_for_metrics_the_previous_model_lacked():
    # Arrange
    import joblib

    ruta = ruta_modelo_trr(9)
    ruta.parent.mkdir(parents=True, exist_ok=True)
    joblib.dump({"metricas": {"r2": None, "mae": 1.5}}, ruta)

    # Act
    resultado = entrenar(datos_entrenamiento())

    # Assert
    assert resultado["delta"]["r2"] is None
    assert isinstance(resultado["delta"]["mae"], float)
