document.addEventListener('DOMContentLoaded', () => {
// Modal
    const addProductBtn = document.getElementById('addProductBtn');
    const addProductModal = document.getElementById('addProductModal');
    const addProductForm = document.getElementById('addProductForm');


    addProductBtn.addEventListener('click', () => {
        openModal('addProductModal');
    });

    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.style.display = 'block';
    }

    window.closeModalAddProduct = function() {
        addProductModal.style.display = 'none';
    };

    /*window.closeModal = function(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.remove('show');
        const content = modal.querySelector('.modal-content');
        if (content) {
            content.innerHTML = '';
        }
    };*/
// Process form - clear fields for success

    function clearForm() {
        document.getElementById('ProductName').value = '';
        document.getElementById('ProductType').value = '';
        document.getElementById('franchise').value = '';
        document.getElementById('Description').value = '';
        console.log('Очистка формы: ВСЕ поля');
    }
// Handle send of form
    addProductForm.addEventListener('submit', (event) => {
        event.preventDefault(); // Prevent default submit
        processAddProduct()
    });
    const processAddProduct = () => {
        const formData = new FormData(addProductForm);
        fetch('add/add_product.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    clearForm()
                    window.location.reload(); //  Для простоты - перезагружаем страницу.
                } else {
                    alert('Ошибка при добавлении продукта: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при отправке данных.');
            });
    }
});