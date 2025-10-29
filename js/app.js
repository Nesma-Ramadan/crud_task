// app.js
const crudForm = document.querySelector('#crudForm');
const contactIdInput = document.querySelector('#contactId');
const contactNameInput = document.querySelector('#contactName');
const contactMobileInput = document.querySelector('#contactMobile');
const submitButton = document.querySelector('#submitButton');

// استهدف tbody
const contactsTbody = document.querySelector('#contactTable tbody');

document.addEventListener('DOMContentLoaded', function () {

    function updateContactTable(contacts) {
        if (!contactsTbody) return;
        contactsTbody.innerHTML = '';

        contacts.forEach(contact => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${contact.ID}</td>
                <td>${contact.Name}</td>
                <td>${contact.Mobile}</td>
                <td>
                    <button class="edit-btn" 
                            data-id="${contact.ID}" 
                            data-name="${contact.Name}" 
                            data-mobile="${contact.Mobile}">Edit</button>
                            </td>
                            <td>
                            <button class="delete-btn" data-id="${contact.ID}">Delete</button>
                </td>
            `;
            contactsTbody.appendChild(row);
        });
    }

    // SSE
    if (window.EventSource) {
        const source = new EventSource('sse_stream.php');
        source.onmessage = function (event) {
            try {
                const data = JSON.parse(event.data);
                if (data.error) {
                    console.error('Error from server:', data.error);
                } else {
                    updateContactTable(data);
                }
            } catch (e) {
                console.error('Parse error:', e);
            }
        };
        source.onerror = function () {
            console.error('SSE failed');
            source.close();
        };
    }

    // Form Submit
    crudForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const id = contactIdInput.value.trim();
        const action = id ? 'update' : 'insert';

        const formData = new FormData();
        formData.append('action', action);
        formData.append('id', id);
        formData.append('name', contactNameInput.value.trim());
        formData.append('mobile', contactMobileInput.value.trim());

        fetch('crud_handler.php', {
            method: 'POST',
            body: formData
        })
            .then(r => r.json())
            .then(d => {
                alert(d.message);
                if (d.status === 'success') {
                    crudForm.reset();
                    contactIdInput.value = '';
                    submitButton.textContent = 'Add';
                }
            })
            .catch(err => alert('Error: ' + err.message));
    });

    // Event Delegation على الـ table
    document.getElementById('contactTable').addEventListener('click', function (e) {
        if (e.target.matches('.delete-btn')) {
            if (!confirm('Delete this contact?')) return;
            const id = e.target.dataset.id;

            const fd = new FormData();
            fd.append('action', 'delete');
            fd.append('id', id);

            fetch('crud_handler.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(d => alert(d.message));
        }

        if (e.target.matches('.edit-btn')) {
            contactIdInput.value = e.target.dataset.id;
            contactNameInput.value = e.target.dataset.name;
            contactMobileInput.value = e.target.dataset.mobile;
            submitButton.textContent = 'Update';
            contactNameInput.focus();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    });

});