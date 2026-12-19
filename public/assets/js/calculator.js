// ============================================================
// Kalkulator kosztów naprawy — obliczenia na żywo (JavaScript)
// Redukuje liczbę przeładowań strony; bez JS działa wersja PHP.
// ============================================================

(function () {
    "use strict";

    const form = document.querySelector("#calc-form");

    if (!form) {
        return;
    }

    const radios = Array.prototype.slice.call(form.querySelectorAll('input[name="service"]'));
    const hoursInput = form.querySelector("#hours");
    const rangeInput = form.querySelector("#hours-range");
    const errorBox = document.querySelector("#calc-error");
    const resultBox = document.querySelector("[data-calc-result]");
    const resultValue = document.querySelector("[data-calc-value]");
    const resultMeta = document.querySelector("[data-calc-meta]");

    if (!hoursInput || !resultBox || !resultValue || !resultMeta) {
        return;
    }

    const HOURS_MIN = 0.5;
    const HOURS_MAX = 1000;
    const RANGE_MIN = rangeInput ? parseFloat(rangeInput.min) || HOURS_MIN : HOURS_MIN;
    const RANGE_MAX = rangeInput ? parseFloat(rangeInput.max) || 24 : 24;

    // Форматирование как в PHP: "1 200,00 zł" (пробел между тысячами, запятая в дробной части)
    function formatCost(value) {
        const parts = Number(value).toFixed(2).split(".");
        const integer = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, " ");
        return integer + "," + parts[1] + " zł";
    }

    function formatHoursLabel(value) {
        return Number(value).toFixed(2).replace(".", ",").replace(/,?0+$/, "");
    }

    function parseHours(rawValue) {
        const normalized = String(rawValue).trim().replace(",", ".");

        if (normalized === "") {
            return { empty: true, value: NaN };
        }
        if (!/^[0-9]+(\.[0-9]+)?$/.test(normalized)) {
            return { empty: false, value: NaN };
        }

        return { empty: false, value: parseFloat(normalized) };
    }

    function isValidHours(value) {
        return Number.isFinite(value) && value > 0 && value <= HOURS_MAX;
    }

    function getSelectedService() {
        const checked = radios.find(function (radio) { return radio.checked; });

        if (!checked) {
            return null;
        }

        return {
            label: checked.getAttribute("data-label") || checked.value,
            price: Number(checked.getAttribute("data-price")) || 0
        };
    }

    function syncRange(value) {
        if (!rangeInput || !Number.isFinite(value) || value <= 0) {
            return;
        }

        const rounded = Math.round(value * 2) / 2;
        const clamped = Math.min(RANGE_MAX, Math.max(RANGE_MIN, rounded));
        rangeInput.value = String(clamped);
    }

    function setResultState(isReady) {
        resultBox.classList.toggle("is-ready", isReady);
        resultBox.classList.toggle("is-empty", !isReady);
    }

    function update(mode) {
        const service = getSelectedService();
        const parsed = parseHours(hoursInput.value);
        let error = "";

        if (!parsed.empty && !isValidHours(parsed.value)) {
            error = "Podaj liczbę godzin większą od zera (maksymalnie 1000).";
        }

        if (mode === "submit") {
            if (!service && parsed.empty) {
                error = "Wybierz usługę i podaj liczbę godzin.";
            } else if (!service) {
                error = "Wybierz usługę.";
            } else if (parsed.empty) {
                error = "Podaj liczbę godzin.";
            }
        }

        if (errorBox) {
            errorBox.textContent = error;
        }
        if (error !== "") {
            hoursInput.setAttribute("aria-invalid", "true");
        } else {
            hoursInput.removeAttribute("aria-invalid");
        }

        if (service && isValidHours(parsed.value) && error === "") {
            const cost = service.price * parsed.value;

            resultValue.textContent = formatCost(cost);
            resultMeta.textContent = service.label + " · " + service.price + " zł/h × " +
                formatHoursLabel(parsed.value) + " h";
            setResultState(true);
            return;
        }

        resultValue.textContent = "—";

        if (error !== "") {
            resultMeta.textContent = "Popraw dane, aby zobaczyć wynik.";
        } else if (!service && parsed.empty) {
            resultMeta.textContent = "Wybierz usługę i podaj liczbę godzin.";
        } else if (!service) {
            resultMeta.textContent = "Wybierz typ usługi, aby zobaczyć koszt.";
        } else {
            resultMeta.textContent = "Podaj liczbę godzin, aby zobaczyć koszt.";
        }

        setResultState(false);
    }

    radios.forEach(function (radio) {
        radio.addEventListener("change", function () {
            update("live");
        });
    });

    hoursInput.addEventListener("input", function () {
        const parsed = parseHours(hoursInput.value);
        if (isValidHours(parsed.value)) {
            syncRange(parsed.value);
        }
        update("live");
    });

    if (rangeInput) {
        rangeInput.addEventListener("input", function () {
            hoursInput.value = rangeInput.value;
            update("live");
        });
    }

    form.querySelectorAll("[data-calc-step]").forEach(function (button) {
        button.addEventListener("click", function () {
            const step = parseFloat(button.getAttribute("data-calc-step")) || 0;
            const parsed = parseHours(hoursInput.value);
            let current = (!parsed.empty && Number.isFinite(parsed.value)) ? parsed.value : (step > 0 ? 0 : 1);
            let next = current + step;

            next = Math.min(HOURS_MAX, Math.max(HOURS_MIN, next));
            next = Math.round(next * 2) / 2;

            hoursInput.value = String(next);
            syncRange(next);
            update("live");
        });
    });

    form.querySelectorAll("[data-calc-preset]").forEach(function (button) {
        button.addEventListener("click", function () {
            const value = parseFloat(button.getAttribute("data-calc-preset"));

            if (!Number.isFinite(value)) {
                return;
            }

            hoursInput.value = String(value);
            syncRange(value);
            update("live");
        });
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();

        const service = getSelectedService();
        const parsed = parseHours(hoursInput.value);

        update("submit");

        if (!service) {
            if (radios[0]) {
                radios[0].focus();
            }
            return;
        }
        if (parsed.empty || !isValidHours(parsed.value)) {
            hoursInput.focus();
            return;
        }

        // Фокус на результате помогает клавиатуре и скринридерам
        resultBox.focus({ preventScroll: false });
    });

    // Начальная синхронизация (в том числе после POST без JS)
    const initial = parseHours(hoursInput.value);
    if (isValidHours(initial.value)) {
        syncRange(initial.value);
    }
    update("live");
})();
