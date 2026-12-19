// ========================================
// ВАЛИДАЦИЯ ФОРМЫ ЗАПИСИ (первая линия — JS)
// ========================================

const bookingForm = document.querySelector("#booking-form");

if (bookingForm) {
    bookingForm.addEventListener("submit", function(event) {
        // НЕ вызываем preventDefault заранее!
        // Сначала валидируем, и только если есть ошибки — блокируем отправку.

        const nameInput  = document.querySelector("#client-name");
        const emailInput = document.querySelector("#client-email");
        const phoneInput = document.querySelector("#client-phone");
        const dateInput  = document.querySelector("#visit-date");

        const nameError  = document.querySelector("#error-name");
        const emailError = document.querySelector("#error-email");
        const phoneError = document.querySelector("#error-phone");
        const dateError  = document.querySelector("#error-date");

        // Очищаем старые ошибки
        nameError.textContent  = "";
        emailError.textContent = "";
        phoneError.textContent = "";
        dateError.textContent  = "";

        let isValid = true;

        if (nameInput.value.trim() === "") {
            nameError.textContent = "Podaj imię i nazwisko";
            isValid = false;
        }

        if (emailInput.value.trim() === "") {
            emailError.textContent = "Podaj adres e-mail";
            isValid = false;
        } else if (!emailInput.value.includes("@")) {
            emailError.textContent = "Nieprawidłowy adres e-mail";
            isValid = false;
        }

        if (phoneInput.value.trim() === "") {
            phoneError.textContent = "Podaj numer telefonu";
            isValid = false;
        }

        if (dateInput.value === "") {
            dateError.textContent = "Wybierz datę wizyty";
            isValid = false;
        }

        // Если есть ошибки — БЛОКИРУЕМ отправку (форма не уйдёт на сервер)
        if (!isValid) {
            event.preventDefault();
        }
        // Если всё ок — НИЧЕГО НЕ ДЕЛАЕМ, форма сама уйдёт на PHP
    });
}