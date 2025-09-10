// assets/js/script.js
document.addEventListener('DOMContentLoaded', () => {
    const contactsTableBody = document.querySelector('#contacts-table tbody');
    const contactForm = document.getElementById('contact-form');
    const contactNameInput = document.getElementById('contact-name');
    const contactPhoneInput = document.getElementById('contact-phone');
    const csvUploadForm = document.getElementById('csv-upload-form');
    const csvFileInput = document.getElementById('csv-file');
    const sendSmsBtn = document.getElementById('send-sms-btn');
    const messageContentInput = document.getElementById('message-content');

    const groupForm = document.getElementById('group-form');
    const groupNameInput = document.getElementById('group-name');
    const addGroupForm = document.getElementById('add-to-group-form');
    const groupSelectInput = document.getElementById('group-select');
    const groupSelectSendInput = document.getElementById('group-select-send');

    // Function to fetch and display all contacts
    const fetchContacts = async (groupId = null) => {
        try {
            let url = 'api/api.php?action=contacts';
            if (groupId) {
                url = `api/api.php?action=group_contacts&group_id=${groupId}`;
            }

            const response = await fetch(url);
            const contacts = await response.json();
            
            contactsTableBody.innerHTML = '';
            
            contacts.forEach(contact => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td><input type="checkbox" data-id="${contact.id}"></td>
                    <td>${contact.name}</td>
                    <td>${contact.phone_number}</td>
                    <td>
                        <button class="delete-btn" data-id="${contact.id}">Delete</button>
                    </td>
                `;
                contactsTableBody.appendChild(row);
            });
            
            document.querySelectorAll('.delete-btn').forEach(button => {
                button.addEventListener('click', handleDeleteContact);
            });

        } catch (error) {
            console.error('Error fetching contacts:', error);
        }
    };
    
    // Function to handle single contact addition
    const handleAddContact = async (event) => {
        event.preventDefault();
        const name = contactNameInput.value.trim();
        const phone_number = contactPhoneInput.value.trim();

        if (!name || !phone_number) {
            alert('Please fill in both name and phone number.');
            return;
        }

        try {
            const response = await fetch('api/api.php?action=contacts', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name, phone_number })
            });
            const result = await response.json();
            if (result.success) {
                alert(result.message);
                contactForm.reset();
                fetchContacts();
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error('Error adding contact:', error);
            alert('An error occurred while adding the contact.');
        }
    };

    // Function to handle CSV file upload
    const handleCsvUpload = async (event) => {
        event.preventDefault();
        const file = csvFileInput.files[0];
        if (!file) {
            alert('Please select a CSV file to upload.');
            return;
        }

        const formData = new FormData();
        formData.append('csv-file', file);

        try {
            const response = await fetch('api/api.php?action=contacts', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                alert(result.message);
                csvUploadForm.reset();
                fetchContacts();
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error('Error uploading CSV:', error);
            alert('An error occurred while uploading the CSV.');
        }
    };

    // Function to handle contact deletion
    const handleDeleteContact = async (event) => {
        const button = event.target;
        const id = button.dataset.id;
        
        if (confirm('Are you sure you want to delete this contact?')) {
            try {
                const response = await fetch('api/api.php?action=contacts', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });
                const result = await response.json();
                if (result.success) {
                    alert(result.message);
                    fetchContacts();
                } else {
                    alert(result.message);
                }
            } catch (error) {
                console.error('Error deleting contact:', error);
                alert('An error occurred while deleting the contact.');
            }
        }
    };
    
    // ----- NEW GROUP FUNCTIONS -----
    
    const fetchGroups = async () => {
        try {
            const response = await fetch('api/api.php?action=groups');
            const groups = await response.json();

            groupSelectInput.innerHTML = '<option value="">-- Select a Group --</option>';
            groupSelectSendInput.innerHTML = '<option value="">-- All Contacts --</option>';

            groups.forEach(group => {
                const option = document.createElement('option');
                option.value = group.id;
                option.textContent = group.group_name;
                groupSelectInput.appendChild(option);

                const optionSend = option.cloneNode(true);
                groupSelectSendInput.appendChild(optionSend);
            });
        } catch (error) {
            console.error('Error fetching groups:', error);
        }
    };

    const handleCreateGroup = async (event) => {
        event.preventDefault();
        const group_name = groupNameInput.value.trim();
        if (!group_name) {
            alert('Please enter a group name.');
            return;
        }
        
        try {
            const response = await fetch('api/api.php?action=groups', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ group_name })
            });
            const result = await response.json();
            if (result.success) {
                alert(result.message);
                groupForm.reset();
                fetchGroups();
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error('Error creating group:', error);
        }
    };

    const handleAddToGroup = async (event) => {
        event.preventDefault();
        const groupId = groupSelectInput.value;
        const selectedCheckboxes = document.querySelectorAll('#contacts-table input[type="checkbox"]:checked');
        const contact_ids = Array.from(selectedCheckboxes).map(checkbox => checkbox.dataset.id);
        
        if (!groupId || contact_ids.length === 0) {
            alert('Please select a group and at least one contact.');
            return;
        }

        try {
            const response = await fetch('api/api.php?action=group_contacts', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ group_id: groupId, contact_ids })
            });
            const result = await response.json();
            if (result.success) {
                alert(result.message);
                selectedCheckboxes.forEach(checkbox => checkbox.checked = false);
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error('Error adding contacts to group:', error);
        }
    };

    const handleSendSms = async () => {
        const message = messageContentInput.value.trim();
        if (!message) {
            alert('Please type a message to send.');
            return;
        }

        const selectedGroupId = groupSelectSendInput.value;
        let phone_numbers = [];
        
        if (selectedGroupId) {
            const response = await fetch(`api/api.php?action=group_contacts&group_id=${selectedGroupId}`);
            const contacts = await response.json();
            phone_numbers = contacts.map(contact => contact.phone_number);
        } else {
            const allContacts = await (await fetch('api/api.php?action=contacts')).json();
            phone_numbers = allContacts.map(contact => contact.phone_number);
        }

        if (phone_numbers.length === 0) {
            alert('No recipients found in the selected group or overall list.');
            return;
        }
        
        try {
            const response = await fetch('api/api.php?action=send_sms', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ phone_numbers, message })
            });

            const result = await response.json();
            if (result.success) {
                alert(result.message);
                messageContentInput.value = '';
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error('Error sending SMS:', error);
            alert('An error occurred while sending the messages.');
        }
    };

    // Initial load of contacts and groups
    fetchContacts();
    fetchGroups();

    // Event listeners
    contactForm.addEventListener('submit', handleAddContact);
    csvUploadForm.addEventListener('submit', handleCsvUpload);
    groupForm.addEventListener('submit', handleCreateGroup);
    addGroupForm.addEventListener('submit', handleAddToGroup);
    sendSmsBtn.addEventListener('click', handleSendSms);

    groupSelectSendInput.addEventListener('change', (event) => {
        const selectedGroupId = event.target.value;
        if (selectedGroupId) {
            fetchContacts(selectedGroupId);
        } else {
            fetchContacts();
        }
    });
});