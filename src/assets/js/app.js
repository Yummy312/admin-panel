

/**
 * @param {number} userId -User ID to delete.
 */
function deleteUser(userId) {
    if (!confirm("Are you sure you want to delete the user with ID: " + userId + "?")) {
        return;
    }

    fetch('/admin/user?id=' + userId, {
        method: 'DELETE',
        
    })
    .then(response => {
        // We check that the request was successful (status 2xx)
        if (response.ok) {
            return response.json();
        }
        
        throw new Error('An HTTP error occurred: ' + response.statusText);
    })
    .then(data => {
        // Answer from PHP (index.php: handleUserDelete)
        if (data.success) {
            alert(data.message);
            //Refresh the page to refresh the list.
            window.location.reload(); 
        } else {
            alert('Failed to remove: ' + data.message);
        }
    })
    .catch(error => {
        // Handling critical network or HTTP errors
        console.error('AJAX error:', error);
        alert('Critical error: ' + error.message);
    });
}