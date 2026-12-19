// ============================================================
// Форма записи на контактной странице
// Живая валидация, счётчик символов, доступные сообщения об ошибках.
// Финальная проверка всё равно выполняется на сервере (PHP).
// ============================================================

(function () {
    "use strict";

    const form = document.querySelector("#booking-form");

    if (!form) {
        return;
    }

    const summary = document.querySelector("#form-summary");
    const submitButton = form.querySelector('button[type="submit"]');
    const descriptionInput = document.querySelector("#description");
    const descriptionCounter = document.querySelector("#description-counter");

    let submitted = false;
    let submitting = false;

    function getTodayString() {
        const today = new Date();
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, "0");
        const day = String(today.getDate()).padStart(2, "0");
        return year + "-" + month + "-" + day;
    }

    function validateName(value) {
        const name = value.trim();
        if (name === "") {
            return "Podaj imię i nazwisko";
        }
        if (name.length > 100) {
            return "Imię i nazwisko może mieć maksymalnie 100 znaków";
        }
        return "";
    }

    function validateEmail(value) {
        const email = value.trim();
        if (email === "") {
            return "Podaj adres e-mail";
        }
        if (email.length > 150) {
            return "Adres e-mail jest zbyt długi";
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            return "Nieprawidłowy adres e-mail";
        }
        return "";
    }

    function validatePhone(value) {
        const phone = value.trim();
        if (phone === "") {
            return "Podaj numer telefonu";
        }
        const digits = phone.replace(/[^0-9]/g, "");
        if (digits.length < 9) {
            return "Numer musi mieć co najmniej 9 cyfr";
        }
        if (digits.length > 15) {
            return "Numer może mieć maksymalnie 15 cyfr";
        }
        return "";
    }

    function validateDate(value) {
        if (value === "") {
            return "Wybierz datę wizyty";
        }
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
            return "Nieprawidłowa data wizyty";
        }
        if (value < getTodayString()) {
            return "Data nie może być w przeszłości";
        }
        return "";
    }

    function validateDescription(value) {
        if (value.length > 2000) {
            return "Opis może mieć maksymalnie 2000 znaków";
        }
        return "";
    }

    const fields = [
        { name: "name", input: document.querySelector("#client-name"), error: document.querySelector("#error-name"), validate: validateName },
        { name: "email", input: document.querySelector("#client-email"), error: document.querySelector("#error-email"), validate: validateEmail },
        { name: "phone", input: document.querySelector("#client-phone"), error: document.querySelector("#error-phone"), validate: validatePhone },
        { name: "date", input: document.querySelector("#visit-date"), error: document.querySelector("#error-date"), validate: validateDate },
        { name: "description", input: descriptionInput, error: document.querySelector("#error-description"), validate: validateDescription }
    ].filter(function (field) {
        return field.input && field.error;
    });

    fields.forEach(function (field) {
        field.group = field.input.closest(".form-group");
        field.touched = false;
    });

    function setFieldError(field, message) {
        field.error.textContent = message;

        if (message !== "") {
            field.input.setAttribute("aria-invalid", "true");
            if (field.group) {
                field.group.classList.add("is-invalid");
            }
        } else {
            field.input.removeAttribute("aria-invalid");
            if (field.group) {
                field.group.classList.remove("is-invalid");
            }
        }
    }

    function validateField(field, showError) {
        const message = field.validate(field.input.value);
        if (showError) {
            setFieldError(field, message);
        }
        return message;
    }

    function updateCounter() {
        if (!descriptionInput || !descriptionCounter) {
            return;
        }
        const length = descriptionInput.value.length;
        descriptionCounter.textContent = length + " / 2000";
        descriptionCounter.classList.toggle("is-near-limit", length > 1900);
    }

    function showSummary(messages) {
        if (!summary) {
            return;
        }

        summary.textContent = "";

        if (!messages.length) {
            summary.hidden = true;
            return;
        }

        const title = document.createElement("p");
        title.className = "form-summary__title";
        title.textContent = "Formularz nie został wysłany. Popraw zaznaczone pola:";

        const list = document.createElement("ul");
        messages.forEach(function (message) {
            const item = document.createElement("li");
            item.textContent = message;
            list.appendChild(item);
        });

        summary.appendChild(title);
        summary.appendChild(list);
        summary.hidden = false;
    }

    fields.forEach(function (field) {
        // Проверяем поле при потере фокуса
        field.input.addEventListener("blur", function () {
            field.touched = true;
            validateField(field, true);
        });

        // После первой проверки ошибка исчезает сразу при исправлении
        field.input.addEventListener("input", function () {
            if (field.name === "description") {
                updateCounter();
            }
            if (field.touched || submitted || field.input.getAttribute("aria-invalid") === "true") {
                validateField(field, true);
            }
        });
    });

    // Если сервер вернул ошибки (POST без JS или после перезагрузки) —
    // связываем их с полями и показываем сводку.
    const initialMessages = [];
    fields.forEach(function (field) {
        const message = field.error.textContent.trim();
        if (message !== "") {
            field.touched = true;
            setFieldError(field, message);
            initialMessages.push(message);
        }
    });

    form.querySelectorAll(".form-error").forEach(function (formError) {
        const message = formError.textContent.trim();
        if (message !== "") {
            initialMessages.push(message);
        }
    });

    if (initialMessages.length > 0) {
        showSummary(initialMessages);
    }

    updateCounter();

    form.addEventListener("submit", function (event) {
        submitted = true;

        const messages = [];
        let firstInvalid = null;

        fields.forEach(function (field) {
            const message = validateField(field, true);
            if (message !== "") {
                messages.push(message);
                if (!firstInvalid) {
                    firstInvalid = field;
                }
            }
        });

        if (messages.length > 0) {
            event.preventDefault();
            showSummary(messages);

            if (firstInvalid) {
                firstInvalid.input.focus();
                if (typeof firstInvalid.input.scrollIntoView === "function") {
                    firstInvalid.input.scrollIntoView({
                        block: "center",
                        behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth"
                    });
                }
            }
            return;
        }

        if (submitting) {
            event.preventDefault();
            return;
        }

        // Все поля верны — форма уходит на сервер (PHP проверит ещё раз)
        submitting = true;
        showSummary([]);

        if (submitButton) {
            submitButton.disabled = true;
            submitButton.classList.add("is-loading");
            submitButton.textContent = "Wysyłanie...";
        }
    });
})();
