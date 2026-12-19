// ========================================
// ВАЛИДАЦИЯ ФОРМЫ ЗАПИСИ (первая линия — JS)
// ========================================

const bookingForm = document.querySelector("#booking-form");

if (bookingForm) {
    const nameInput  = document.querySelector("#client-name");
    const emailInput = document.querySelector("#client-email");
    const phoneInput = document.querySelector("#client-phone");
    const dateInput  = document.querySelector("#visit-date");
    const descriptionInput = document.querySelector("#description");

    const nameError  = document.querySelector("#error-name");
    const emailError = document.querySelector("#error-email");
    const phoneError = document.querySelector("#error-phone");
    const dateError  = document.querySelector("#error-date");
    const descriptionError = document.querySelector("#error-description");

    // Сегодняшняя дата в формате YYYY-MM-DD (как у input[type="date"])
    function getTodayString() {
        const today = new Date();
        const year  = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, "0");
        const day   = String(today.getDate()).padStart(2, "0");
        return year + "-" + month + "-" + day;
    }

    function emailLooksValid(value) {
        // Простая проверка: текст@домен.зона без пробелов
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    }

    // Очищаем ошибку поля, как только пользователь начал его исправлять
    function clearErrorOnInput(input, errorElement) {
        if (!input || !errorElement) {
            return;
        }
        input.addEventListener("input", function () {
            errorElement.textContent = "";
        });
    }

    clearErrorOnInput(nameInput, nameError);
    clearErrorOnInput(emailInput, emailError);
    clearErrorOnInput(phoneInput, phoneError);
    clearErrorOnInput(dateInput, dateError);
    clearErrorOnInput(descriptionInput, descriptionError);

    bookingForm.addEventListener("submit", function (event) {
        // НЕ вызываем preventDefault заранее:
        // сначала валидируем, и только если есть ошибки — блокируем отправку.
        // Если всё ок — форма уходит на сервер, где проверка повторяется.

        nameError.textContent = "";
        emailError.textContent = "";
        phoneError.textContent = "";
        dateError.textContent = "";
        if (descriptionError) {
            descriptionError.textContent = "";
        }

        let isValid = true;

        const nameValue = nameInput.value.trim();
        if (nameValue === "") {
            nameError.textContent = "Podaj imię i nazwisko";
            isValid = false;
        } else if (nameValue.length > 100) {
            nameError.textContent = "Maksymalnie 100 znaków";
            isValid = false;
        }

        const emailValue = emailInput.value.trim();
        if (emailValue === "") {
            emailError.textContent = "Podaj adres e-mail";
            isValid = false;
        } else if (!emailLooksValid(emailValue)) {
            emailError.textContent = "Nieprawidłowy adres e-mail";
            isValid = false;
        }

        const phoneValue = phoneInput.value.trim();
        const phoneDigits = phoneValue.replace(/[^0-9]/g, "");
        if (phoneValue === "") {
            phoneError.textContent = "Podaj numer telefonu";
            isValid = false;
        } else if (phoneDigits.length < 9) {
            phoneError.textContent = "Numer musi mieć co najmniej 9 cyfr";
            isValid = false;
        } else if (phoneDigits.length > 15) {
            phoneError.textContent = "Numer może mieć maksymalnie 15 cyfr";
            isValid = false;
        }

        if (dateInput.value === "") {
            dateError.textContent = "Wybierz datę wizyty";
            isValid = false;
        } else if (dateInput.value < getTodayString()) {
            dateError.textContent = "Data nie może być w przeszłości";
            isValid = false;
        }

        if (descriptionInput && descriptionInput.value.length > 2000) {
            if (descriptionError) {
                descriptionError.textContent = "Opis może mieć maksymalnie 2000 znaków";
            }
            isValid = false;
        }

        // Если есть ошибки — БЛОКИРУЕМ отправку (форма не уйдёт на сервер)
        if (!isValid) {
            event.preventDefault();
        }
    });
}
