<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Student; use App\Models\Teacher; use App\Models\SchoolClass; use App\Models\Subject; use App\Models\AcademicYear; use App\Models\Section;
use App\Models\ClassRoutine; use App\Models\Exam; use App\Models\Mark; use App\Models\FeeStructure; use App\Models\FeeCollection; use App\Models\Transaction; use App\Models\Notice;
class DemoSeeder extends Seeder {
    public function run(): void {
        $year=AcademicYear::firstOrCreate(['name'=>'2026'],['start_date'=>'2026-01-01','end_date'=>'2026-12-31','is_current'=>true]);
        $classes=SchoolClass::all();
        $sections=Section::all();
        $subjects=Subject::all();
        // Teachers 10
        $teacherNames=['Abdul Kader','Fatema Begum','Rahim Uddin','Shakila Khatun','Mizanur Rahman','Nasima Akter','Arif Hossain','Saleha Begum','Imran Chowdhury','Rina Parvin'];
        $teachers=[];
        foreach($teacherNames as $i=>$n){
            $teachers[] = Teacher::firstOrCreate(['email'=>'teacher'.($i+1).'@demo.test'],['name'=>$n,'phone'=>'01XXXXXXXX'.($i+1),'designation'=>'Assistant Teacher','salary'=>25000+ $i*1000,'status'=>'active']);
        }
        // Students 10
        $studentNames=['Rakib Hasan','Nusrat Jahan','Tanvir Ahmed','Mim Akter','Sabbir Rahman','Sharmin Akter','Hasan Ali','Priya Das','Arif Khan','Sumaiya Islam'];
        $students=[];
        foreach($studentNames as $i=>$n){
            $cls=$classes[$i % $classes->count()] ?? $classes->first();
            $sec=$sections->where('class_id',$cls->id)->first();
            $st=Student::firstOrCreate(['name'=>$n,'class_id'=>$cls->id],[
                'gender'=>$i%2==0?'Male':'Female',
                'date_of_birth'=>'2019-01-'.str_pad($i+1,2,'0',STR_PAD_LEFT),
                'blood_group'=>'B+',
                'admission_date'=>'2026-01-01',
                'section_id'=>$sec?$sec->id:null,
                'academic_year_id'=>$year->id,
                'roll_no'=>($i+1),
                'status'=>'active'
            ]);
            $st->guardian()->firstOrCreate(['student_id'=>$st->id],['father_name'=>'Father '.$n,'father_phone'=>'01XXXXXXXX9','mother_name'=>'Mother '.$n,'guardian_name'=>$n.' Guardian','guardian_phone'=>'01XXXXXXXX9','address'=>'Dhaka']);
            $students[]=$st;
        }
        // Routines 10
        $days=['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday'];
        foreach($students as $i=>$st){
            if($i>=10) break;
            $sub=$subjects[$i % $subjects->count()];
            $tch=$teachers[$i % count($teachers)];
            ClassRoutine::firstOrCreate([
                'class_id'=>$st->class_id,'day_of_week'=>$days[$i % count($days)],'start_time'=>'08:00','subject_id'=>$sub->id
            ],['end_time'=>'08:50','teacher_id'=>$tch->id,'academic_year_id'=>$year->id,'room_no'=>'R'.($i+1)]);
        }
        // Exams + Marks
        foreach(['Midterm 2026','Final 2026'] as $ex){
            $exam=Exam::firstOrCreate(['name'=>$ex,'academic_year_id'=>$year->id],['start_date'=>'2026-03-01','end_date'=>'2026-03-10','status'=>'ongoing']);
            foreach($students as $st){
                foreach($subjects->take(4) as $sub){
                    Mark::firstOrCreate([
                        'exam_id'=>$exam->id,'student_id'=>$st->id,'subject_id'=>$sub->id
                    ],['full_mark'=>100,'obtained_mark'=>60+rand(0,40),'subject_name'=>$sub->name]);
                }
            }
        }
        // Fee Structures
        foreach($classes as $c){
            FeeStructure::firstOrCreate(['class_id'=>$c->id,'academic_year_id'=>$year->id],['admission_fee'=>1000,'monthly_tuition'=>500,'exam_fee'=>300]);
        }
        // Fee Collections 10
        foreach($students as $i=>$st){
            FeeCollection::firstOrCreate(['student_id'=>$st->id,'month'=>'January','year'=>2026],[
                'academic_year_id'=>$year->id,'tuition_fee'=>500,'admission_fee'=>1000,'total_amount'=>1500,'paid_amount'=>1500,'due_amount'=>0,'receipt_no'=>'RCPDEMO'.$i,'payment_date'=>'2026-01-05','payment_method'=>'cash'
            ]);
        }
        // Transactions 10
        $cats=[['income','Tuition','January Fee',5000],['expense','Salary','January Salary',25000],['income','Admission','Admission Fee',2000],['expense','Utility','Electricity',1200]];
        foreach(range(0,9) as $i){
            $c=$cats[$i%count($cats)];
            Transaction::create(['type'=>$c[0],'category'=>$c[1],'title'=>$c[2].' '.$i,'amount'=>$c[3]+rand(0,500),'date'=>'2026-01-'.str_pad(($i%28)+1,2,'0',STR_PAD_LEFT)]);
        }
        // Notices 10
        foreach(range(1,10) as $i){
            Notice::firstOrCreate(['title'=>'Notice '.$i],['body'=>'This is demo notice '.$i,'publish_date'=>'2026-01-0'.$i,'is_published'=>true,'target'=>'all']);
        }
    }
}
