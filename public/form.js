const bookingForm = document.querySelector("#booking-form");

if (bookingForm) {
    bookingForm.addEventListener("submit", function(event) {
        // НЕ ВЫЗЫВАЕМ preventDefault ЗАРАНЕЕ!

        const nameInput  = document.querySelector("#client-name");
        const emailInput = document.querySelector("#client-email");
        const phoneInput = document.querySelector("#client-phone");
        const dateInput  = document.querySelector("#visit-date");

        const nameError  = document.querySelector("#error-name");
        const emailError = document.querySelector("#error-email");
        const phoneError = document.querySelector("#error-phone");
        const dateError  = document.querySelector("#error-date");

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

        // Jeśli są błędy — BLOKUJEMY wysyłkę.
        if (!isValid) {
            event.preventDefault();
        }
        // Jeśli wszystko ok — NIC NIE ROBIMY.
    });
}