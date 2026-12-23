<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Student;
class UpdateDemoStudentsSeeder extends Seeder {
    public function run(): void {
        $students=Student::take(10)->get();
        foreach($students as $i=>$st){
            $st->update([
                'name_bangla'=>'ছাত্র '.$st->name,
                'birth_certificate_no'=>'BR'.date('Y').str_pad($i+1,4,'0',STR_PAD_LEFT),
                'permanent_village'=>'Village '.($i+1),
                'permanent_post_office'=>'PostOffice '.($i+1),
                'permanent_thana'=>'Thana '.($i+1),
                'permanent_district'=>'Dhaka',
                'current_house'=>'House '.($i+1),
                'current_road'=>'Road '.($i+1),
                'current_ward'=>($i%5)+1,
                'current_thana'=>'Thana '.($i+1),
                'current_district'=>'Dhaka',
                'previous_school'=>$i<2?'Previous School':'',
                'previous_class'=>$i<2?'Nursery':'',
            ]);
            $g=$st->guardian;
            if($g){
                $g->update([
                    'father_name_bangla'=>'পিতা '.$st->name,
                    'father_name_english'=>strtoupper('Father '.$st->name),
                    'mother_name_bangla'=>'মাতা '.$st->name,
                    'mother_name_english'=>strtoupper('Mother '.$st->name),
                    'father_profession'=>'Business',
                    'father_office_address'=>'Dhaka Office '.$i,
                    'mother_profession'=>'Teacher',
                    'mother_office_address'=>'Dhaka',
                ]);
            }
        }
    }
}
