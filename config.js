// config.js
const API_URL = 'http://localhost/thc/api.php';

let currentLoggedUser = null;

async function apiRequest(endpoint, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (data && (method === 'POST' || method === 'PUT')) {
        if (currentLoggedUser) {
            data.currentUser = currentLoggedUser;
        }
        options.body = JSON.stringify(data);
    }
    
    let url = `${API_URL}?endpoint=${endpoint}`;
    
    if (method === 'GET' && data) {
        const params = new URLSearchParams(data);
        url += `&${params.toString()}`;
    }
    if (method === 'DELETE' && data && data.id) {
        url += `&id=${data.id}`;
    }
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.error || 'Une erreur est survenue');
        }
        
        return result;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}