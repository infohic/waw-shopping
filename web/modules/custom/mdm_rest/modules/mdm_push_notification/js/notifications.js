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
        console.log(title, description, document.querySelector(".generalNotification"));
        pushNotify({
          title: title,
          description: description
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
