document.addEventListener('DOMContentLoaded', function() {
    const phoneInput = document.getElementById('PhoneNumber');

    phoneInput.addEventListener('input', function(e) {
        let inputVal = phoneInput.value.replace(/\D/g, '');
        let formattedVal = '+7 (';
        let index = 0;

        if (inputVal.length > 0) {
            formattedVal += inputVal.substring(index, 3);
            index = 3;
        } else {
            formattedVal = '+7 ('; // Начальное значение
        }

        if (inputVal.length > 3) {
            formattedVal += ') ' + inputVal.substring(index, 6);
            index = 6;
        }
        if (inputVal.length > 6) {
            formattedVal += '-' + inputVal.substring(index, 8);
            index = 8;
        }
        if (inputVal.length > 8) {
            formattedVal += '-' + inputVal.substring(index, 10);
        }

        phoneInput.value = formattedVal;
    });

    phoneInput.addEventListener('focus', function() {
        if (!this.value) {
            this.value = '+7 ('; // Устанавливаем начальное значение при фокусе
        }
    });

    phoneInput.addEventListener('blur', function() {
        if (this.value === '+7 (') {
            this.value = ''; // Убираем значение по умолчанию, если ничего не введено
        }
    });

    phoneInput.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && phoneInput.value === '+7 (') {
            e.preventDefault(); // Запретить удаление "+7 ("
        }
    });
});