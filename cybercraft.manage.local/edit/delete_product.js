document.addEventListener('DOMContentLoaded', function() {
    const deleteProductButtons = document.querySelectorAll('.delete-product-btn');

    deleteProductButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;

            if (confirm('Вы уверены, что хотите удалить этот продукт?')) {
                fetch('edit/delete_product.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=${productId}`
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            location.reload();
                        } else {
                            alert('Ошибка при удалении продукта: ' + data.error);
                        }
                    })
                    .catch(error => {
                        console.error('Ошибка:', error);
                        alert('Произошла ошибка при отправке запроса.');
                    });
            }
        });
    });
});