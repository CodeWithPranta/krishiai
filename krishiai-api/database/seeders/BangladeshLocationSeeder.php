<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Division;
use App\Models\Union;
use App\Models\Upazila;
use Illuminate\Database\Seeder;

class BangladeshLocationSeeder extends Seeder
{
    /**
     * Seed the Bangladesh administrative hierarchy: Division -> Zila -> Upazila -> Union.
     *
     * English and Bengali names are stored for every tier.
     */
    public function run(): void
    {
        $now = now();

        foreach (self::locations() as $divisionName => $division) {
            $divisionId = Division::insertGetId([
                'name_en' => $divisionName,
                'name_bn' => $division['bn'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($division['districts'] as $districtName => $district) {
                $districtId = District::insertGetId([
                    'division_id' => $divisionId,
                    'name_en' => $districtName,
                    'name_bn' => $district['bn'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($district['upazilas'] ?? [] as $upazilaName => $upazila) {
                    $upazilaId = Upazila::insertGetId([
                        'district_id' => $districtId,
                        'name_en' => $upazilaName,
                        'name_bn' => $upazila['bn'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $unionRows = [];

                    foreach ($upazila['unions'] ?? [] as $unionName => $unionNameBn) {
                        $unionRows[] = [
                            'upazila_id' => $upazilaId,
                            'name_en' => $unionName,
                            'name_bn' => $unionNameBn,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($unionRows !== []) {
                        Union::insert($unionRows);
                    }
                }
            }
        }
    }

    /**
     * Administrative lookup data in English and Bengali.
     *
     * Coverage: all 8 divisions and all 64 districts, every upazila of Khulna
     * Division plus the upazilas used by the demo listings, and the unions of
     * the upazilas used by demo data. The full national register (495 upazilas,
     * 4,578 unions) should be imported from an authoritative source into this
     * same tree before production use.
     *
     * @return array<string, array{bn: string, districts: array<string, array{bn: string, upazilas?: array<string, array{bn: string, unions?: array<string, string>}>}>}>
     */
    private static function locations(): array
    {
        return [
            'Dhaka' => ['bn' => 'ঢাকা', 'districts' => [
                'Dhaka' => ['bn' => 'ঢাকা'],
                'Faridpur' => ['bn' => 'ফরিদপুর'],
                'Gazipur' => ['bn' => 'গাজীপুর'],
                'Gopalganj' => ['bn' => 'গোপালগঞ্জ'],
                'Kishoreganj' => ['bn' => 'কিশোরগঞ্জ', 'upazilas' => [
                    'Nikli' => ['bn' => 'নিকলি', 'unions' => [
                        'Nikli' => 'নিকলি',
                    ]],
                ]],
                'Madaripur' => ['bn' => 'মাদারীপুর'],
                'Manikganj' => ['bn' => 'মানিকগঞ্জ'],
                'Munshiganj' => ['bn' => 'মুন্সিগঞ্জ'],
                'Narayanganj' => ['bn' => 'নারায়ণগঞ্জ'],
                'Narsingdi' => ['bn' => 'নরসিংদী'],
                'Rajbari' => ['bn' => 'রাজবাড়ী'],
                'Shariatpur' => ['bn' => 'শরীয়তপুর'],
                'Tangail' => ['bn' => 'টাঙ্গাইল'],
            ]],
            'Chattogram' => ['bn' => 'চট্টগ্রাম', 'districts' => [
                'Bandarban' => ['bn' => 'বান্দরবান'],
                'Brahmanbaria' => ['bn' => 'ব্রাহ্মণবাড়িয়া'],
                'Chandpur' => ['bn' => 'চাঁদপুর'],
                'Chattogram' => ['bn' => 'চট্টগ্রাম'],
                "Cox's Bazar" => ['bn' => 'কক্সবাজার'],
                'Cumilla' => ['bn' => 'কুমিল্লা'],
                'Feni' => ['bn' => 'ফেনী'],
                'Khagrachhari' => ['bn' => 'খাগড়াছড়ি'],
                'Lakshmipur' => ['bn' => 'লক্ষ্মীপুর'],
                'Noakhali' => ['bn' => 'নোয়াখালী'],
                'Rangamati' => ['bn' => 'রাঙ্গামাটি'],
            ]],
            'Rajshahi' => ['bn' => 'রাজশাহী', 'districts' => [
                'Bogura' => ['bn' => 'বগুড়া', 'upazilas' => [
                    'Bogura Sadar' => ['bn' => 'বগুড়া সদর', 'unions' => [
                        'Gokul' => 'গোকুল',
                    ]],
                ]],
                'Chapainawabganj' => ['bn' => 'চাপাইনবাবগঞ্জ'],
                'Joypurhat' => ['bn' => 'জয়পুরহাট'],
                'Naogaon' => ['bn' => 'নওগাঁ'],
                'Natore' => ['bn' => 'নাটোর'],
                'Pabna' => ['bn' => 'পাবনা'],
                'Rajshahi' => ['bn' => 'রাজশাহী'],
                'Sirajganj' => ['bn' => 'সিরাজগঞ্জ', 'upazilas' => [
                    'Belkuchi' => ['bn' => 'বেলকুচি', 'unions' => [
                        'Belkuchi' => 'বেলকুচি',
                        'Bhangabari' => 'ভাঙাবাড়ি',
                    ]],
                ]],
            ]],
            'Khulna' => ['bn' => 'খুলনা', 'districts' => [
                'Khulna' => ['bn' => 'খুলনা', 'upazilas' => [
                    'Khulna Sadar' => ['bn' => 'খুলনা সদর'],
                    'Batiaghata' => ['bn' => 'বাটিয়াঘাটা', 'unions' => [
                        'Batiaghata' => 'বাটিয়াঘাটা',
                        'Amirabad' => 'আমিরাবাদ',
                        'Jalma' => 'জালমা',
                    ]],
                    'Dacope' => ['bn' => 'দাকোপ', 'unions' => [
                        'Bajua' => 'বাজুয়া',
                        'Sutarkhali' => 'সুতারখালী',
                        'Banishanta' => 'বানিশান্তা',
                        'Pankhali' => 'পানখালী',
                    ]],
                    'Dighalia' => ['bn' => 'দিঘলিয়া'],
                    'Dumuria' => ['bn' => 'ডুমুরিয়া', 'unions' => [
                        'Dumuria' => 'ডুমুরিয়া',
                        'Rangpur' => 'রংপুর',
                        'Maguraghona' => 'মাগুরাঘোনা',
                        'Khornia' => 'খর্নিয়া',
                        'Sharsha' => 'শার্শা',
                        'Shovna' => 'শোভনা',
                        'Ghutudia' => 'ঘুটুদিয়া',
                        'Aranghata' => 'আড়ংঘাটা',
                        'Dhamalia' => 'ধামালিয়া',
                        'Bakultala' => 'বাকুলতলা',
                        'Gania' => 'গানিয়া',
                    ]],
                    'Koyra' => ['bn' => 'কয়রা'],
                    'Paikgachha' => ['bn' => 'পাইকগাছা'],
                    'Phultala' => ['bn' => 'ফুলতলা'],
                    'Rupsa' => ['bn' => 'রূপসা'],
                    'Terokhada' => ['bn' => 'তেরখাদা'],
                ]],
                'Bagerhat' => ['bn' => 'বাগেরহাট', 'upazilas' => [
                    'Bagerhat Sadar' => ['bn' => 'বাগেরহাট সদর'],
                    'Chitalmari' => ['bn' => 'চিতলমারী'],
                    'Fakirhat' => ['bn' => 'ফকিরহাট'],
                    'Kachua' => ['bn' => 'কচুয়া'],
                    'Mollahat' => ['bn' => 'মোল্লাহাট'],
                    'Mongla' => ['bn' => 'মোংলা'],
                    'Morrelganj' => ['bn' => 'মোরেলগঞ্জ'],
                    'Rampal' => ['bn' => 'রামপাল'],
                    'Sarankhola' => ['bn' => 'সরণখোলা'],
                ]],
                'Satkhira' => ['bn' => 'সাতক্ষীরা', 'upazilas' => [
                    'Satkhira Sadar' => ['bn' => 'সাতক্ষীরা সদর'],
                    'Assasuni' => ['bn' => 'আশাশুনি'],
                    'Debhata' => ['bn' => 'দেবহাটা'],
                    'Kalaroa' => ['bn' => 'কালারোয়া'],
                    'Kaliganj' => ['bn' => 'কালিগঞ্জ'],
                    'Shyamnagar' => ['bn' => 'শ্যামনগর', 'unions' => [
                        'Shyamnagar' => 'শ্যামনগর',
                        'Atulia' => 'আটুলিয়া',
                        'Gabura' => 'গাবুরা',
                        'Padma Pukur' => 'পদ্মপুকুর',
                        'Buri Goalini' => 'বুড়িগোলিনী',
                    ]],
                    'Tala' => ['bn' => 'তালা'],
                ]],
                'Jashore' => ['bn' => 'যশোর', 'upazilas' => [
                    'Jashore Sadar' => ['bn' => 'যশোর সদর'],
                    'Abhaynagar' => ['bn' => 'অভয়নগর', 'unions' => [
                        'Shripur' => 'শ্রীপুর',
                    ]],
                    'Bagherpara' => ['bn' => 'বাঘারপাড়া'],
                    'Chaugachha' => ['bn' => 'চৌগাছা'],
                    'Jhikargachha' => ['bn' => 'ঝিকরগাছা'],
                    'Keshabpur' => ['bn' => 'কেশবপুর'],
                    'Manirampur' => ['bn' => 'মণিরামপুর'],
                    'Sharsha' => ['bn' => 'শার্শা'],
                ]],
                'Jhenaidah' => ['bn' => 'ঝিনাইদহ', 'upazilas' => [
                    'Jhenaidah Sadar' => ['bn' => 'ঝিনাইদহ সদর'],
                    'Harinakunda' => ['bn' => 'হরিণাকুন্ডা'],
                    'Kaliganj' => ['bn' => 'কালিগঞ্জ'],
                    'Kotchandpur' => ['bn' => 'কোটচাঁদপুর'],
                    'Maheshpur' => ['bn' => 'মহেশপুর'],
                    'Shailkupa' => ['bn' => 'শৈলকুপা'],
                ]],
                'Kushtia' => ['bn' => 'কুষ্টিয়া', 'upazilas' => [
                    'Kushtia Sadar' => ['bn' => 'কুষ্টিয়া সদর'],
                    'Bheramara' => ['bn' => 'ভেড়ামারা'],
                    'Daulatpur' => ['bn' => 'দৌলতপুর'],
                    'Khoksa' => ['bn' => 'খোকসা'],
                    'Kumarkhali' => ['bn' => 'কুমারখালী'],
                    'Mirpur' => ['bn' => 'মিরপুর'],
                ]],
                'Magura' => ['bn' => 'মাগুরা', 'upazilas' => [
                    'Magura Sadar' => ['bn' => 'মাগুরা সদর'],
                    'Mohammadpur' => ['bn' => 'মোহাম্মদপুর'],
                    'Shalikha' => ['bn' => 'শালিখা'],
                    'Sreepur' => ['bn' => 'শ্রীপুর'],
                ]],
                'Narail' => ['bn' => 'নড়াইল', 'upazilas' => [
                    'Narail Sadar' => ['bn' => 'নড়াইল সদর'],
                    'Kalia' => ['bn' => 'কালিয়া'],
                    'Lohagara' => ['bn' => 'লোহাগড়া'],
                ]],
                'Chuadanga' => ['bn' => 'চুয়াডাঙ্গা', 'upazilas' => [
                    'Chuadanga Sadar' => ['bn' => 'চুয়াডাঙ্গা সদর'],
                    'Alamdanga' => ['bn' => 'আলমডাঙ্গা'],
                    'Damurhuda' => ['bn' => 'দামুড়হুদা'],
                    'Jibannagar' => ['bn' => 'জীবননগর'],
                ]],
                'Meherpur' => ['bn' => 'মেহেরপুর', 'upazilas' => [
                    'Meherpur Sadar' => ['bn' => 'মেহেরপুর সদর'],
                    'Gangni' => ['bn' => 'গংনী'],
                    'Mujibnagar' => ['bn' => 'মুজিবনগর'],
                ]],
            ]],
            'Barishal' => ['bn' => 'বরিশাল', 'districts' => [
                'Barishal' => ['bn' => 'বরিশাল'],
                'Barguna' => ['bn' => 'বরগুনা'],
                'Bhola' => ['bn' => 'ভোলা'],
                'Jhalokati' => ['bn' => 'ঝালকাঠি'],
                'Patuakhali' => ['bn' => 'পটুয়াখালী', 'upazilas' => [
                    'Bauphal' => ['bn' => 'বাউফল', 'unions' => [
                        'Bauphal' => 'বাউফল',
                    ]],
                ]],
                'Pirojpur' => ['bn' => 'পিরোজপুর'],
            ]],
            'Sylhet' => ['bn' => 'সিলেট', 'districts' => [
                'Sylhet' => ['bn' => 'সিলেট'],
                'Habiganj' => ['bn' => 'হবিগঞ্জ'],
                'Moulvibazar' => ['bn' => 'মৌলভীবাজার'],
                'Sunamganj' => ['bn' => 'সুনামগঞ্জ'],
            ]],
            'Rangpur' => ['bn' => 'রংপুর', 'districts' => [
                'Rangpur' => ['bn' => 'রংপুর'],
                'Dinajpur' => ['bn' => 'দিনাজপুর'],
                'Gaibandha' => ['bn' => 'গাইবান্ধা'],
                'Kurigram' => ['bn' => 'কুড়িগ্রাম'],
                'Lalmonirhat' => ['bn' => 'লালমনিরহাট'],
                'Nilphamari' => ['bn' => 'নীলফামারী'],
                'Panchagarh' => ['bn' => 'পঞ্চগড়'],
                'Thakurgaon' => ['bn' => 'ঠাকুরগাঁও'],
            ]],
            'Mymensingh' => ['bn' => 'ময়মনসিংহ', 'districts' => [
                'Mymensingh' => ['bn' => 'ময়মনসিংহ'],
                'Jamalpur' => ['bn' => 'জামালপুর'],
                'Netrokona' => ['bn' => 'নেত্রকোণা'],
                'Sherpur' => ['bn' => 'শেরপুর'],
            ]],
        ];
    }
}
