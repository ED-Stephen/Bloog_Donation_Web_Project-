// API Base URL
const API_BASE_URL = 'http://localhost/blood-donation-api/api';

// Load donors on page load
document.addEventListener('DOMContentLoaded', function() {
    loadDonors();
    updateStats();
    setupEventListeners();
});

// Setup event listeners
function setupEventListeners() {
    // Endpoint selector
    document.getElementById('api-endpoint').addEventListener('change', function(e) {
        handleEndpointChange(e.target.value);
    });

    // Execute button
    document.getElementById('execute-btn').addEventListener('click', executeApiRequest);

    // Search button
    document.getElementById('search-btn').addEventListener('click', function() {
        executeApiRequest();
    });

    // Register button
    document.getElementById('register-btn').addEventListener('click', registerDonor);

    // Smooth scrolling for navigation
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Handle endpoint change
function handleEndpointChange(endpoint) {
    const searchParams = document.getElementById('search-params');
    const registerForm = document.getElementById('register-form');
    const apiUrl = document.getElementById('api-url');

    searchParams.style.display = 'none';
    registerForm.style.display = 'none';

    switch(endpoint) {
        case 'search-blood':
            searchParams.style.display = 'block';
            document.getElementById('search-value').placeholder = 'Enter blood type (e.g., O+, A-)';
            apiUrl.textContent = `${API_BASE_URL}/donors/read.php?blood_type=[value]`;
            break;
        case 'search-city':
            searchParams.style.display = 'block';
            document.getElementById('search-value').placeholder = 'Enter city name (e.g., Kigali)';
            apiUrl.textContent = `${API_BASE_URL}/donors/read.php?city=[value]`;
            break;
        case 'register':
            registerForm.style.display = 'block';
            apiUrl.textContent = `${API_BASE_URL}/donors/create.php`;
            break;
        case 'read':
            apiUrl.textContent = `${API_BASE_URL}/donors/read.php`;
            break;
        case 'emergency':
            apiUrl.textContent = `${API_BASE_URL}/donors/emergency.php`;
            break;
    }
}

// Execute API request
async function executeApiRequest() {
    const endpoint = document.getElementById('api-endpoint').value;
    let url = '';

    switch(endpoint) {
        case 'read':
            url = `${API_BASE_URL}/donors/read.php`;
            break;
        case 'emergency':
            url = `${API_BASE_URL}/donors/emergency.php`;
            break;
        case 'search-blood':
            const bloodType = document.getElementById('search-value').value;
            if (!bloodType) {
                alert('Please enter a blood type');
                return;
            }
            url = `${API_BASE_URL}/donors/read.php?blood_type=${encodeURIComponent(bloodType)}`;
            break;
        case 'search-city':
            const city = document.getElementById('search-value').value;
            if (!city) {
                alert('Please enter a city');
                return;
            }
            url = `${API_BASE_URL}/donors/read.php?city=${encodeURIComponent(city)}`;
            break;
        case 'register':
            // Register is handled separately
            return;
    }

    try {
        document.getElementById('response-status').textContent = 'Loading...';
        document.getElementById('response-display').textContent = 'Fetching data...';

        const response = await fetch(url);
        const data = await response.json();
        
        document.getElementById('response-status').textContent = `Status: ${response.status}`;
        document.getElementById('response-display').textContent = JSON.stringify(data, null, 2);
        
        // If it's a read operation, update the table
        if (endpoint === 'read' || endpoint === 'emergency') {
            displayDonors(data.data || []);
        }
    } catch (error) {
        document.getElementById('response-status').textContent = 'Error';
        document.getElementById('response-display').textContent = JSON.stringify({
            error: error.message
        }, null, 2);
    }
}

// Register new donor
async function registerDonor() {
    const name = document.getElementById('reg-name').value;
    const bloodType = document.getElementById('reg-blood-type').value;
    const city = document.getElementById('reg-city').value;
    const phone = document.getElementById('reg-phone').value;
    const lastDonation = document.getElementById('reg-last-donation').value;

    if (!name || !bloodType || !city || !phone) {
        alert('Please fill in all required fields');
        return;
    }

    const donorData = {
        name: name,
        blood_type: bloodType,
        city: city,
        phone: phone
    };

    if (lastDonation) {
        donorData.last_donation_date = lastDonation;
    }

    try {
        document.getElementById('response-status').textContent = 'Registering...';
        document.getElementById('response-display').textContent = 'Sending data...';

        const response = await fetch(`${API_BASE_URL}/donors/create.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(donorData)
        });

        const data = await response.json();
        
        document.getElementById('response-status').textContent = `Status: ${response.status}`;
        document.getElementById('response-display').textContent = JSON.stringify(data, null, 2);

        if (response.ok) {
            // Clear form
            document.getElementById('reg-name').value = '';
            document.getElementById('reg-blood-type').value = '';
            document.getElementById('reg-city').value = '';
            document.getElementById('reg-phone').value = '';
            document.getElementById('reg-last-donation').value = '';
            
            // Reload donors and stats
            loadDonors();
            updateStats();
            
            alert('Donor registered successfully!');
        }
    } catch (error) {
        document.getElementById('response-status').textContent = 'Error';
        document.getElementById('response-display').textContent = JSON.stringify({
            error: error.message
        }, null, 2);
    }
}

// Load all donors and display in table
async function loadDonors() {
    try {
        const response = await fetch(`${API_BASE_URL}/donors/read.php`);
        const data = await response.json();
        displayDonors(data.data || []);
    } catch (error) {
        console.error('Error loading donors:', error);
        document.getElementById('donors-table-body').innerHTML = `
            <tr>
                <td colspan="7" class="loading">Error loading donors</td>
            </tr>
        `;
    }
}

// Display donors in table
function displayDonors(donors) {
    const tbody = document.getElementById('donors-table-body');
    
    if (donors.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="loading">No donors found</td>
            </tr>
        `;
        return;
    }

    let html = '';
    donors.forEach((donor, index) => {
        const bloodClass = getBloodClass(donor.blood_type);
        const lastDonation = donor.last_donation_date || 'Never';
        
        html += `
            <tr>
                <td>${index + 1}</td>
                <td>${donor.name}</td>
                <td><span class="blood-badge ${bloodClass}">${donor.blood_type}</span></td>
                <td>${donor.city}</td>
                <td>${donor.phone}</td>
                <td>${lastDonation}</td>
                <td>
                    <button class="btn btn-small btn-outline" onclick="deleteDonor(${index + 1})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

// Get blood type CSS class
function getBloodClass(bloodType) {
    const classes = {
        'A+': 'blood-Ap',
        'A-': 'blood-An',
        'B+': 'blood-Bp',
        'B-': 'blood-Bn',
        'AB+': 'blood-ABp',
        'AB-': 'blood-ABn',
        'O+': 'blood-Op',
        'O-': 'blood-On'
    };
    return classes[bloodType] || '';
}

// Delete donor
async function deleteDonor(id) {
    if (!confirm('Are you sure you want to delete this donor?')) {
        return;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/donors/delete.php`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: id })
        });

        const data = await response.json();
        
        if (response.ok) {
            alert('Donor deleted successfully');
            loadDonors();
            updateStats();
        } else {
            alert('Error deleting donor: ' + data.message);
        }
    } catch (error) {
        alert('Error deleting donor');
        console.error(error);
    }
}

// Update statistics
async function updateStats() {
    try {
        const response = await fetch(`${API_BASE_URL}/donors/read.php`);
        const data = await response.json();
        
        if (data.data) {
            document.getElementById('total-donors').textContent = data.data.length;
            
            // Count unique cities
            const cities = new Set(data.data.map(d => d.city));
            document.getElementById('total-cities').textContent = cities.size;
        }
    } catch (error) {
        console.error('Error updating stats:', error);
    }
}
// Slideshow variables
let slideIndex = 1;

// Initialize slideshow on page load
document.addEventListener('DOMContentLoaded', function() {
    showSlides(slideIndex);
    loadDonors();
    updateStats();
    setupEventListeners();
    
    // Auto advance slides every 5 seconds
    setInterval(function() {
        changeSlide(1);
    }, 5000);
});

// Change slide function (called from prev/next buttons)
function changeSlide(n) {
    showSlides(slideIndex += n);
}

// Current slide function (called from dots)
function currentSlide(n) {
    showSlides(slideIndex = n);
}

// Main slideshow function
function showSlides(n) {
    let i;
    let slides = document.getElementsByClassName("mySlides");
    let dots = document.getElementsByClassName("dot");
    
    if (slides.length === 0) return; // Exit if no slides found
    
    if (n > slides.length) { slideIndex = 1; }
    if (n < 1) { slideIndex = slides.length; }
    
    // Hide all slides
    for (i = 0; i < slides.length; i++) {
        slides[i].style.display = "none";
    }
    
    // Remove active class from all dots
    for (i = 0; i < dots.length; i++) {
        dots[i].className = dots[i].className.replace(" active", "");
    }
    
    // Show current slide and activate current dot
    slides[slideIndex - 1].style.display = "block";
    if (dots.length > 0) {
        dots[slideIndex - 1].className += " active";
    }
}

// Select endpoint from dropdown menu
function selectEndpoint(endpoint) {
    const select = document.getElementById('api-endpoint');
    if (select) {
        select.value = endpoint;
        
        // Trigger change event
        const event = new Event('change', { bubbles: true });
        select.dispatchEvent(event);
        
        // Scroll to API demo section
        document.getElementById('api-demo').scrollIntoView({ behavior: 'smooth' });
    }
}

// Dropdown menu hover functionality
document.addEventListener('DOMContentLoaded', function() {
    // Add hover functionality for dropdowns
    const dropdowns = document.querySelectorAll('.dropdown');
    
    dropdowns.forEach(dropdown => {
        dropdown.addEventListener('mouseenter', function() {
            const menu = this.querySelector('.dropdown-menu');
            if (menu) {
                menu.style.display = 'block';
                menu.style.opacity = '1';
                menu.style.visibility = 'visible';
                menu.style.transform = 'translateY(0)';
            }
        });
        
        dropdown.addEventListener('mouseleave', function() {
            const menu = this.querySelector('.dropdown-menu');
            if (menu) {
                menu.style.display = 'none';
                menu.style.opacity = '0';
                menu.style.visibility = 'hidden';
                menu.style.transform = 'translateY(-10px)';
            }
        });
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                menu.style.display = 'none';
                menu.style.opacity = '0';
                menu.style.visibility = 'hidden';
            });
        }
    });
});

// Rest of your existing functions (loadDonors, updateStats, executeApiRequest, etc.)
// ... keep all your existing functions from previous main.js file

// Navbar background change on scroll
window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 100) {
        navbar.style.background = 'linear-gradient(135deg, #5a67d8 0%, #6b46a1 100%)';
    } else {
        navbar.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
    }
});