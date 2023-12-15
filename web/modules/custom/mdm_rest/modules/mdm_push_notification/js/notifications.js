/*jshint esversion: 6 */

document.addEventListener('DOMContentLoaded', () => {
  'use strict';

  const items = document.querySelectorAll('.item-notify');

  const pushNotify = (data, url) => {
    axios.post(url, data)
      .then(response => {
        console.log('POST request successful');
        console.log('Response:', response.data);
        alert("Notification has been sent!");
      })
      .catch(error => {
        console.error('POST request error:', error);
      });
  };

  items.forEach(item => {
    item.addEventListener('click', (e) => {
      const id = item.getAttribute('data-id');
      const type = item.getAttribute('data-type');
      const notifyUrl = item.getAttribute('data-notify-url');


      if (type === 'general') {
        const title = document.querySelector(".generalNotification input[name='title']").value;
        const description = document.querySelector(".generalNotification textarea[name='description']").value;

        // Get the selected value from the dropdown
        const categoriesDropdown = document.querySelector(".generalNotification select[name='categories_dropdown']");
        const selectedCategory = categoriesDropdown.options[categoriesDropdown.selectedIndex].value;
        const brandDropdown = document.querySelector(".generalNotification select[name='brands_dropdown']");
        const selectedBrand = brandDropdown.options[brandDropdown.selectedIndex].value;
        const productAutofill = document.querySelector(".generalNotification input[name='product_select']");
        const selectedProduct = productAutofill.value;


        console.log(title, description, selectedBrand, selectedCategory, selectedProduct);
        pushNotify({
          title: title,
          description: description,
          selectedCategory: selectedCategory,
          selectedBrand: selectedBrand,
          selectedProduct: selectedProduct
        }, notifyUrl);
      }

      if (type === 'productVariations' || type === 'categories') {
        pushNotify({
          id: id
        }, notifyUrl);
      }

      item.remove();

    });
  });
});
