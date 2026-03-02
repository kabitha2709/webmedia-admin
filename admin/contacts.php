<?php
require_once 'config/database.php';
require_once 'includes/email_functions.php'; // We'll create this
check_login();

// Handle status update with auto-reply
if (isset($_POST['update_status'])) {
    $id = intval($_POST['contact_id']);
    $status = sanitize_input($_POST['status']);
    
    // Get contact details
    $stmt = $conn->prepare("SELECT * FROM contacts WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $contact = $stmt->get_result()->fetch_assoc();
    
    // Update status
    $stmt = $conn->prepare("UPDATE contacts SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    
    // Send auto-reply when status changes to "replied"
    if ($status == 'replied') {
        $to = $contact['email'];
        $name = $contact['name'];
        $subject = "Regarding your contact message to WebMedia News";
        
        // Create email content
        $emailContent = generateAutoReplyEmail($name, $contact['subject']);
        
        // Send email
        if (sendAutoReplyEmail($to, $name, $subject, $emailContent)) {
            // Log email sent
            $stmt = $conn->prepare("UPDATE contacts SET replied_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    }
    
    header("Location: contacts.php?msg=updated");
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM contacts WHERE id = $id");
    header("Location: contacts.php?msg=deleted");
    exit();
}

// Handle manual reply
if (isset($_POST['send_reply'])) {
    $id = intval($_POST['contact_id']);
    $reply_message = sanitize_input($_POST['reply_message']);
    
    // Get contact details
    $stmt = $conn->prepare("SELECT * FROM contacts WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $contact = $stmt->get_result()->fetch_assoc();
    
    // Update status first (regardless of email success)
    $stmt = $conn->prepare("UPDATE contacts SET status = 'replied', replied_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    // Try to send email (optional - won't fail if email doesn't work)
    $to = $contact['email'];
    $name = $contact['name'];
    $subject = "Re: Your message to WebMedia News";
    $emailContent = generateManualReplyEmail($name, $contact['message'], $reply_message);
    
    // Attempt to send email but don't fail if it doesn't work
    $emailSent = @sendAutoReplyEmail($to, $name, $subject, $emailContent);
    
    if ($emailSent) {
        header("Location: contacts.php?msg=replied");
    } else {
        header("Location: contacts.php?msg=replied_no_email");
    }
    exit();
}

// Fetch contacts
$contacts = $conn->query("SELECT * FROM contacts ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacts - News Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #198754; }
        .gradient-bg { background: linear-gradient(135deg, #198754 0%, #063921ff 100%); }
        .email-preview {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        .email-preview h3 { color: #198754; margin-top: 0; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content p-4 lg:p-8 lg:ml-64">
        <div class="flex items-center justify-between mb-6 lg:hidden">
            <h1 class="text-2xl font-bold text-gray-800">Contacts</h1>
            <button onclick="toggleSidebar()" class="p-2 rounded-lg bg-white shadow-md">
                <i class="fas fa-bars text-gray-600"></i>
            </button>
        </div>
        
        <?php include 'includes/header.php'; ?>
        
        <div class="mt-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-6">Contact Messages</h1>

            <?php if (isset($_GET['msg'])): ?>
            <div class="<?php echo $_GET['msg'] == 'email_failed' ? 'bg-yellow-100 border-yellow-400 text-yellow-700' : 'bg-green-100 border-green-400 text-green-700'; ?> border px-4 py-3 rounded mb-4">
                <?php 
                $messages = [
                    'updated' => 'Status updated successfully!',
                    'deleted' => 'Contact deleted successfully!',
                    'replied' => 'Reply sent successfully!',
                    'replied_no_email' => 'Status updated! Note: Email could not be sent (SMTP not configured on localhost).',
                    'email_failed' => 'Status updated! Note: Email sending failed. Please configure SMTP in php.ini for production.'
                ];
                echo $messages[$_GET['msg']] ?? 'Action completed!';
                ?>
            </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="gradient-bg">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Phone</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Subject</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Message</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-white uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($contact = $contacts->fetch_assoc()): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($contact['name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($contact['email']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($contact['phone']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($contact['subject']); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <div class="max-w-xs truncate" title="<?php echo htmlspecialchars($contact['message']); ?>">
                                        <?php echo htmlspecialchars(substr($contact['message'], 0, 50)) . '...'; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                        <select name="status" onchange="this.form.submit()" class="text-xs px-2 py-1 rounded-full <?php 
                                            echo $contact['status'] == 'new' ? 'bg-blue-100 text-blue-800' : 
                                                ($contact['status'] == 'read' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); 
                                        ?>">
                                            <option value="new" <?php echo $contact['status'] == 'new' ? 'selected' : ''; ?>>New</option>
                                            <option value="read" <?php echo $contact['status'] == 'read' ? 'selected' : ''; ?>>Read</option>
                                            <option value="replied" <?php echo $contact['status'] == 'replied' ? 'selected' : ''; ?>>Replied</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M d, Y', strtotime($contact['created_at'])); ?>
                                    <?php if (isset($contact['replied_at']) && $contact['replied_at']): ?>
                                        <br><small class="text-green-600">Replied: <?php echo date('M d', strtotime($contact['replied_at'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="viewMessage(<?php echo $contact['id']; ?>, '<?php echo htmlspecialchars(addslashes($contact['name'])); ?>', '<?php echo htmlspecialchars(addslashes($contact['message'])); ?>')" 
                                            class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="showReplyModal(<?php echo $contact['id']; ?>, '<?php echo htmlspecialchars(addslashes($contact['name'])); ?>', '<?php echo htmlspecialchars(addslashes($contact['email'])); ?>')" 
                                            class="text-green-600 hover:text-green-900 mr-3">
                                        <i class="fas fa-reply"></i>
                                    </button>
                                    <a href="mailto:<?php echo $contact['email']; ?>" class="text-purple-600 hover:text-purple-900 mr-3">
                                        <i class="fas fa-envelope"></i>
                                    </a>
                                    <a href="?delete=<?php echo $contact['id']; ?>" 
                                       onclick="return confirm('Are you sure?')" 
                                       class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- View Message Modal -->
    <div id="messageModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold" id="modalTitle"></h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="mt-2">
                <p class="text-gray-700" id="modalMessage"></p>
            </div>
        </div>
    </div>

    <!-- Reply Modal -->
    <div id="replyModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold" id="replyTitle"></h3>
                <button onclick="closeReplyModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="contact_id" id="replyContactId">
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">To:</label>
                    <input type="text" id="replyToEmail" class="w-full px-3 py-2 border rounded" readonly>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Subject:</label>
                    <input type="text" name="subject" value="Re: Your message to WebMedia News" class="w-full px-3 py-2 border rounded">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-700 mb-2">Your Reply Message:</label>
                    <textarea name="reply_message" rows="6" class="w-full px-3 py-2 border rounded" required></textarea>
                </div>
                <div class="mb-6 email-preview">
                    <h4 class="font-bold mb-2">Email Preview:</h4>
                    <div id="emailPreview">
                        <p>Dear <span id="previewName"></span>,</p>
                        <p>Thank you for contacting WebMedia News...</p>
                        <p>Your reply will appear here.</p>
                        <p>Best regards,<br>WebMedia News Team</p>
                    </div>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeReplyModal()" class="px-4 py-2 border rounded hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" name="send_reply" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-paper-plane mr-2"></i> Send Reply
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function viewMessage(id, name, message) {
            document.getElementById('modalTitle').textContent = 'Message from ' + name;
            document.getElementById('modalMessage').textContent = message;
            document.getElementById('messageModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('messageModal').classList.add('hidden');
        }

        function showReplyModal(id, name, email) {
            document.getElementById('replyContactId').value = id;
            document.getElementById('replyTitle').textContent = 'Reply to ' + name;
            document.getElementById('replyToEmail').value = email;
            document.getElementById('previewName').textContent = name;
            document.getElementById('replyModal').classList.remove('hidden');
        }

        function closeReplyModal() {
            document.getElementById('replyModal').classList.add('hidden');
        }

        // Update email preview when typing
        document.querySelector('textarea[name="reply_message"]').addEventListener('input', function() {
            document.getElementById('emailPreview').innerHTML = `
                <p>Dear <span id="previewName">${document.getElementById('previewName').textContent}</span>,</p>
                <p>Thank you for contacting WebMedia News. We have received your message and appreciate you reaching out to us.</p>
                <p><strong>Our Response:</strong></p>
                <p style="background: #f0f0f0; padding: 10px; border-left: 3px solid #198754; margin: 10px 0;">${this.value}</p>
                <p>If you have any further questions, please don't hesitate to contact us.</p>
                <p>Best regards,<br>
                <strong>WebMedia News Team</strong><br>
                Phone: +91 98765 43210<br>
                Email: contact@webmedianews.com<br>
                Website: www.webmedianews.com</p>
                <hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;">
                <p style="color: #666; font-size: 12px;">
                    This is an automated response. Please do not reply to this email directly.<br>
                    © ${new Date().getFullYear()} WebMedia News. All rights reserved.
                </p>
            `;
        });
    </script>
</body>
</html>