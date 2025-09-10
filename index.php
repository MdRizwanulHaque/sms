<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk SMS Sender</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <h1>Bulk SMS Sender</h1>

        <section class="contact-section">
            <h2>Contact Management</h2>
            <form id="contact-form">
                <input type="text" id="contact-name" placeholder="Contact Name" required>
                <input type="text" id="contact-phone" placeholder="Phone Number" required pattern="\d{10,15}" title="Please enter a valid phone number (10-15 digits)">
                <button type="submit" id="add-contact-btn">Add Contact</button>
            </form>
            
            <form id="csv-upload-form" enctype="multipart/form-data">
                <label for="csv-file">Or Upload CSV File:</label>
                <input type="file" id="csv-file" accept=".csv" required>
                <button type="submit">Upload Contacts</button>
            </form>

            <p>
                <a href="contact_template.csv" download>Download CSV Template</a>
            </p>

            <div class="contacts-list">
                <h3>Existing Contacts</h3>
                <table id="contacts-table">
                    <thead>
                        <tr>
                            <th>Select</th>
                            <th>Name</th>
                            <th>Phone Number</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        </tbody>
                </table>
            </div>
        </section>
        
        <section class="group-section">
            <h2>Group Management</h2>
            <form id="group-form">
                <input type="text" id="group-name" placeholder="New Group Name" required>
                <button type="submit">Create Group</button>
            </form>
            
            <form id="add-to-group-form">
                <label for="group-select">Add selected contacts to group:</label>
                <select id="group-select" required>
                    <option value="">-- Select a Group --</option>
                </select>
                <button type="submit">Add to Group</button>
            </form>
        </section>

        <section class="sms-sender-section">
            <h2>Send Bulk SMS</h2>
            <div class="group-select-send">
                <label for="group-select-send">Send to Group:</label>
                <select id="group-select-send">
                    <option value="">-- All Contacts --</option>
                </select>
            </div>
            <textarea id="message-content" placeholder="Type your message here..." required></textarea>
            <button id="send-sms-btn">Send SMS</button>
        </section>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>