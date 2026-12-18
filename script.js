const navToggle = document.querySelector(".nav-toggle");
const navMenu = document.querySelector(".site-nav ul");

if (!navToggle || !navMenu) {
    console.error("Не нашёл кнопку или меню. Проверьте HTML.");
} else {
    navToggle.addEventListener("click", function() {
        navMenu.classList.toggle("open");
    });
}

// ========================================
// ВАЛИДАЦИЯ ФОРМЫ ЗАПИСИ
// ========================================

const bookingForm = document.querySelector("#booking-form");

bookingForm.addEventListener("submit", function(event) {
    event.preventDefault();

    // 1. Находим все поля
    const nameInput  = document.querySelector("#client-name");
    const emailInput = document.querySelector("#client-email");
    const phoneInput = document.querySelector("#client-phone");
    const dateInput  = document.querySelector("#visit-date");

    // 2. Находим все места для ошибок
    const nameError  = document.querySelector("#error-name");
    const emailError = document.querySelector("#error-email");
    const phoneError = document.querySelector("#error-phone");
    const dateError  = document.querySelector("#error-date");

    // 3. Очищаем старые ошибки — иначе они будут «висеть» с прошлой попытки
    nameError.textContent  = "";
    emailError.textContent = "";
    phoneError.textContent = "";
    dateError.textContent  = "";

    // 4. Флаг — «всё ли в порядке». Пока считаем, что да
    let isValid = true;

    // 5. Проверяем поле имени
    if (nameInput.value.trim() === "") {
        nameError.textContent = "Podaj imię i nazwisko";
        isValid = false;
    }

    // 6. Проверяем email
    if (emailInput.value.trim() === "") {
        emailError.textContent = "Podaj adres e-mail";
        isValid = false;
    } else if (!emailInput.value.includes("@")) {
        emailError.textContent = "Nieprawidłowy adres e-mail";
        isValid = false;
    }

    // 7. Проверяем телефон
    if (phoneInput.value.trim() === "") {
        phoneError.textContent = "Podaj numer telefonu";
        isValid = false;
    }

    // 8. Проверяем дату
    if (dateInput.value === "") {
        dateError.textContent = "Wybierz datę wizyty";
        isValid = false;
    }

    // 9. Если всё ок — показываем «спасибо» и очищаем форму
    if (isValid) {
        const success = document.querySelector("#success-message");
        success.classList.add("visible");
        bookingForm.reset();
    }
});