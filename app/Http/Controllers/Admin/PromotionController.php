<?php
/**
 * SPDX-License-Identifier: MIT
 * (c) 2025 GegoSoft Technologies and GegoK12 Contributors
 */
namespace App\Http\Controllers\Admin;

use App\Http\Resources\Exam as ExamResource;
use App\Http\Requests\PromotionAddRequest;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Models\StudentAcademic;
use Illuminate\Http\Request;
use App\Models\Academics\Exam;
use App\Models\StandardLink;
use App\Traits\LogActivity;
use App\Helpers\SiteHelper;
use League\Csv\Writer;
use App\Traits\Common;
// use App\Models\Exam;
use App\Models\User;
use SplFileObject;
use Exception;
use Log;

class PromotionController extends Controller
{
    use LogActivity;
    use Common;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
        $standardLink = SiteHelper::getStandardLinkList(Auth::user()->school_id); 

        $curr_academic_year = SiteHelper::getAcademicYear(Auth::user()->school_id);

        // exams.exam_type never existed — type lives on exam_types via exam_type_id (code FINAL = End Of Year)
        $exam = Exam::query()
            ->with(['examType', 'subject'])
            ->where('school_id', Auth::user()->school_id)
            ->where('academic_year_id', $curr_academic_year->id)
            ->whereRelation('examType', 'code', 'FINAL')
            ->get();
        $exam = ExamResource::collection($exam)->groupby('standard_id');

        $array=[];

        $array['curr_academic_yearlist']    =   $curr_academic_year;
        $array['standardLinklist']          =   $standardLink;
        $array['examlist']                  =   $exam;

        return $array;
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
        return view('/admin/promotion/create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function export(PromotionAddRequest $request)
    {
        //
        try
        { 
            $standardLink   =   StandardLink::where('id',$request->curr_standardlink_id)->first();
            $standard_name  =   $standardLink->StandardSection;
            $exam           =   Exam::where('id',$request->exam_id)->where('standard_id',$request->curr_standardlink_id)->first();
            $users          = User::where('school_id',Auth::user()->school_id)->ByRole(6)->whereHas('studentAcademic',function ($q) use ($standardLink) 
            {
                $q->where('standardLink_id',$standardLink->id);
            })->get();
            
            if(count($users) > 0)
            { 
                $location_path   = public_path().'/uploads/promotion';
                if( ! \File::isDirectory($location_path)) 
                {
                    \File::makeDirectory($location_path,0777, true);
                }

                $file   =   'uploads/promotion/promotionlist'.$standard_name.date('_d-m-Y_H_i_s').'.csv';
                $file_open = fopen($file, 'w');

                fputcsv($file_open,['std_school_pay_number','student_name','academic_status','comments'], ',', '"', '\\');
      
                foreach($users as $user)
                { 
                    $studentAcademic = StudentAcademic::where([['user_id',$user->id],['school_id',Auth::user()->school_id],['academic_year_id',$request->curr_academic_year_id]])->first();
                    $csv_file=[];

                    $csv_file[] = \App\Services\Students\LearnerNumbers::schoolPay($user);
                    $csv_file[] = $user->userprofile->firstname.' '.$user->userprofile->lastname;
                    $csv_file[] = 'P';
                    $csv_file[] = '';
                
                    fputcsv($file_open,$csv_file, ',', '"', '\\');
                }
                $res['path'] = url($file);
            }
            else
            {
                $res['success'] = "No Students Found";
            }
            return $res;

            $message=('Student Promotionlist Exported Successfully');

            $ip= $this->getRequestIP();
            $this->doActivityLog(
                Auth::user(),
                Auth::user(),
                ['ip' => $ip, 'details' => $_SERVER['HTTP_USER_AGENT'] ],
                LOGNAME_EXPORT_STUDENT_PROMOTION,
                $message
            );

        }
        catch(Exception $e)
        {
            Log::info($e->getMessage());
            //dd($e->getMessage());
        }
    }

}