// Parking Lot Monitoring frontend helpers.
// The dashboard is server-rendered; this script provides a manual data refresh.
async function refreshParkingData() {
    try {
        const response = await fetch('../../api/parking/get_parking_data.php', { headers: { 'Accept': 'application/json' } });
        if (!response.ok) throw new Error('Request failed');
        const result = await response.json();
        console.info('Parking monitoring data refreshed:', result);
        return result;
    } catch (error) {
        console.error('Unable to refresh parking data:', error);
        return null;
    }
}

// Available in the browser console for demonstration and API testing.
window.refreshParkingData = refreshParkingData;
