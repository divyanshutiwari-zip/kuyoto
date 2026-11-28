<?php

namespace App\Support;

/**
 * Approximate city-centre coordinates (lat, lng) used for "near me", distance badges and
 * nearest-city detection. Add / correct any city from Superadmin → Locations (lat / lng fields).
 */
final class IndiaCities
{
    public const COORDS = [
        'Lucknow' => [26.8467, 80.9462], 'Varanasi' => [25.3176, 82.9739], 'Prayagraj' => [25.4358, 81.8463], 'Kanpur' => [26.4499, 80.3319],
        'Agra' => [27.1767, 78.0081], 'Noida' => [28.5355, 77.3910], 'Ghaziabad' => [28.6692, 77.4538], 'Gorakhpur' => [26.7606, 83.3732],
        'Meerut' => [28.9845, 77.7064], 'Bareilly' => [28.3670, 79.4304], 'Ayodhya' => [26.7922, 82.1998], 'Aligarh' => [27.8974, 78.0880],
        'Jhansi' => [25.4484, 78.5685], 'Mathura' => [27.4924, 77.6737], 'Mirzapur' => [25.1337, 82.5644], 'Azamgarh' => [26.0739, 83.1859],
        'Ballia' => [25.7584, 84.1487], 'Jaunpur' => [25.7464, 82.6837], 'Patna' => [25.5941, 85.1376], 'Gaya' => [24.7914, 85.0002],
        'Muzaffarpur' => [26.1209, 85.3647], 'Bhagalpur' => [25.2425, 86.9842], 'Darbhanga' => [26.1542, 85.8918], 'Purnia' => [25.7771, 87.4753],
        'Indore' => [22.7196, 75.8577], 'Bhopal' => [23.2599, 77.4126], 'Jabalpur' => [23.1815, 79.9864], 'Gwalior' => [26.2183, 78.1828],
        'Ujjain' => [23.1765, 75.7885], 'Rewa' => [24.5362, 81.3037], 'Jaipur' => [26.9124, 75.7873], 'Jodhpur' => [26.2389, 73.0243],
        'Udaipur' => [24.5854, 73.7125], 'Kota' => [25.2138, 75.8648], 'Ajmer' => [26.4499, 74.6399], 'Bikaner' => [28.0229, 73.3119],
        'Mumbai' => [19.0760, 72.8777], 'Pune' => [18.5204, 73.8567], 'Nagpur' => [21.1458, 79.0882], 'Nashik' => [19.9975, 73.7898],
        'Aurangabad' => [19.8762, 75.3433], 'Kolhapur' => [16.7050, 74.2433], 'New Delhi' => [28.6139, 77.2090], 'Delhi' => [28.7041, 77.1025],
        'Gurugram' => [28.4595, 77.0266], 'Faridabad' => [28.4089, 77.3178], 'Panipat' => [29.3909, 76.9635], 'Rohtak' => [28.8955, 76.6066],
        'Bengaluru' => [12.9716, 77.5946], 'Mysuru' => [12.2958, 76.6394], 'Mangaluru' => [12.9141, 74.8560], 'Hubballi' => [15.3647, 75.1240],
        'Chennai' => [13.0827, 80.2707], 'Coimbatore' => [11.0168, 76.9558], 'Madurai' => [9.9252, 78.1198], 'Tiruchirappalli' => [10.7905, 78.7047],
        'Hyderabad' => [17.3850, 78.4867], 'Warangal' => [17.9689, 79.5941], 'Visakhapatnam' => [17.6868, 83.2185], 'Vijayawada' => [16.5062, 80.6480],
        'Tirupati' => [13.6288, 79.4192], 'Kolkata' => [22.5726, 88.3639], 'Siliguri' => [26.7271, 88.3953], 'Durgapur' => [23.5204, 87.3119],
        'Ahmedabad' => [23.0225, 72.5714], 'Surat' => [21.1702, 72.8311], 'Vadodara' => [22.3072, 73.1812], 'Rajkot' => [22.3039, 70.8022],
        'Ludhiana' => [30.9010, 75.8573], 'Amritsar' => [31.6340, 74.8723], 'Jalandhar' => [31.3260, 75.5762], 'Chandigarh' => [30.7333, 76.7794],
        'Dehradun' => [30.3165, 78.0322], 'Haridwar' => [29.9457, 78.1642], 'Rishikesh' => [30.0869, 78.2676], 'Haldwani' => [29.2183, 79.5130],
        'Ranchi' => [23.3441, 85.3096], 'Jamshedpur' => [22.8046, 86.2029], 'Dhanbad' => [23.7957, 86.4304], 'Raipur' => [21.2514, 81.6296],
        'Bilaspur' => [22.0797, 82.1409], 'Bhubaneswar' => [20.2961, 85.8245], 'Cuttack' => [20.4625, 85.8830], 'Kochi' => [9.9312, 76.2673],
        'Thiruvananthapuram' => [8.5241, 76.9366], 'Kozhikode' => [11.2588, 75.7804], 'Guwahati' => [26.1445, 91.7362], 'Shimla' => [31.1048, 77.1734],
        'Manali' => [32.2432, 77.1892], 'Srinagar' => [34.0837, 74.7973], 'Jammu' => [32.7266, 74.8570], 'Panaji' => [15.4909, 73.8278],
        'Thane' => [19.2183, 72.9781], 'Navi Mumbai' => [19.0330, 73.0297], 'Gandhinagar' => [23.2156, 72.6369], 'Bhilai' => [21.1938, 81.3509],
        'Sagar' => [23.8388, 78.7378], 'Satna' => [24.6005, 80.8322], 'Moradabad' => [28.8386, 78.7733], 'Saharanpur' => [29.9680, 77.5510],
        'Sultanpur' => [26.2648, 82.0727], 'Rae Bareli' => [26.2309, 81.2400], 'Sitapur' => [27.5680, 80.6790], 'Basti' => [26.8140, 82.7630],
    ];

    /** Great-circle distance in km. */
    /** Fill missing city coordinates (fresh installs, newly added cities). */
    public static function backfill(): int
    {
        $n = 0;
        foreach (self::COORDS as $name => [$lat, $lng]) {
            $n += \Illuminate\Support\Facades\DB::table('locations')->whereIn('type', ['city', 'town', 'district'])->where('name', $name)->whereNull('lat')->update(['lat' => $lat, 'lng' => $lng]);
        }

        return $n;
    }

    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round($r * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }
}
