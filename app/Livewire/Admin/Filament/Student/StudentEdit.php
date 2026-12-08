<?php

    namespace App\Livewire\Admin\Filament\Student;

    use Filament\Actions\Contracts\HasActions;
    use Filament\Actions\Concerns\InteractsWithActions;
    use Filament\Actions\Action;
    use Filament\Schemas\Schema;
    use Filament\Schemas\Components\Section;
    use Filament\Schemas\Components\Grid;
    use App\Models\Batch;
    use App\Models\Course;
    use App\Models\BatchStudent;
    use App\Models\Recovery;
    use App\Models\Student;
    use Filament\Forms\Components\DatePicker;
    use Filament\Forms\Components\Repeater;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
    use Filament\Forms\Components\TextInput;
    use Filament\Forms\Concerns\InteractsWithForms;
    use Filament\Forms\Contracts\HasForms;
    use Filament\Notifications\Notification;
    use Filament\Schemas\Components\Utilities\Get;
    use Filament\Schemas\Components\Utilities\Set;
    use App\Support\Admissions\CourseFeePolicy;
    use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
    use Filament\Tables\Columns\TextColumn;
    use Filament\Tables\Concerns\InteractsWithTable;
    use Filament\Tables\Contracts\HasTable;
    use Illuminate\Database\Eloquent\Builder;
    use Illuminate\Database\Eloquent\Relations\Relation;
    use Livewire\Component;

    class StudentEdit extends Component implements HasForms, HasTable, HasActions {
        use InteractsWithActions;
        use InteractsWithForms,InteractsWithTable;

        public $student_id;

        protected function getTableColumns(): array
        {
            return[
                SpatieMediaLibraryImageColumn::make('dp.url')
                    ->collection('student_dp')
                ->rounded(),
                TextColumn::make('name'),
                TextColumn::make('mobile'),
                TextColumn::make('father_name'),
                TextColumn::make('date_of_birth')->date('d-M-Y'),
                TextColumn::make('gender')->extraAttributes(['class'=>'capitalize']),
                TextColumn::make('nationality'),
                TextColumn::make('cnic_passport'),

            ];
        }

        protected function getTableQuery(): Builder|Relation
        {
            return Student::query()->where('id',$this->student_id);
        }

        protected function getTableActions(): array
        {
            return [
                Action::make('edit')
                    ->mountUsing(fn (Schema $schema, Student $record) => $schema->fill([
                              'name' => $record->name,
                              'father_name' => $record->father_name,
                              'mobile' => $record->mobile,
                              'date_of_birth' => $record->date_of_birth,
                              'gender' => $record->gender,
                              'nationality' => $record->nationality,
                              'cnic_passport' => $record->cnic_passport,
                    ]))
                    ->schema([
                        Section::make()
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('dp')
                            ->collection('student_dp')
                            ->image()
                            ->maxSize(500),
                        TextInput::make('name'),
                        TextInput::make('father_name'),
                        TextInput::make('mobile'),
                        DatePicker::make('date_of_birth'),
                        Select::make('gender')
                        ->options([
                            'male'=>'Male',
                            'female'=>'Female',
                                  ]),
                        Select::make('nationality')
                        ->options([
                            'Pakistani'=>'Pakistani',
                            'Foreign'=>'Foreign',
                                  ]),
                        TextInput::make('cnic_passport'),

                             ])->columns(2)
                           ])
                ->action(function(Student $record, $data){
                    $record->name = $data['name'];
                    $record->father_name = $data['father_name'];
                    $record->mobile = $data['mobile'];
                    $record->date_of_birth = $data['date_of_birth'];
                    $record->gender = $data['gender'];
                    $record->nationality = $data['nationality'];
                    $record->cnic_passport = $data['cnic_passport'];
                    $record->save();
                    Notification::make()
                        ->title('Student Edited Successfully')
                        ->success()
                        ->send();
                }),
                Action::make('add_batch')->label('Add Batch')
                ->schema([
                    Grid::make()
                    ->schema([
                        Select::make('batch_id')
                            ->label('Batch')
                        ->options(Batch::all()->pluck('title','id'))
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            $course = $this->courseForBatch($state);

                            if ($course) {
                                $set('recoveries', [[
                                    'amount' => $course->price,
                                    'due_date' => now()->addDay()->format('Y-m-d'),
                                ]]);
                            }
                        })
                        ->helperText(fn (Get $get): ?string => $this->feeRulesHint($this->courseForBatch($get('batch_id'))))
                        ->columnSpan(2),
                    DatePicker::make('session_start_date')
                    ->required(),
                    DatePicker::make('session_end_date')
                    ->required(),
                        Repeater::make('recoveries')
                            ->label('Installments/Recoveries')
                        ->schema([
                                     TextInput::make('amount')
                                         ->required()
                                         ->numeric()
                                         ->disabled(function (Get $get): bool {
                                             $course = $this->courseForBatch($get('../../batch_id'));

                                             return $course !== null && ! $course->allowsDiscount() && ! $course->allowsInstallments();
                                         })
                                         ->dehydrated(),
                                     DatePicker::make('due_date')->required(),
                                 ])
                            ->columnSpan(2)
                            ->columns(2)
                            ->minItems(1)
                            ->maxItems(fn (Get $get): ?int => $this->courseForBatch($get('batch_id'))?->allowsInstallments() === false ? 1 : null),
                             ]),

                ])
                ->action(function (Student $record, $data, Action $action){
                    $course = $this->courseForBatch($data['batch_id']);
                    $violations = $course
                        ? CourseFeePolicy::violations($course, array_column($data['recoveries'], 'amount'), CourseFeePolicy::coursePrice($course))
                        : [];

                    if ($violations !== []) {
                        Notification::make()
                            ->title('Fee schedule not allowed')
                            ->body(implode(' ', $violations))
                            ->danger()
                            ->send();

                        $action->halt();
                    }

                    $batch_student = BatchStudent::create([
                        'student_id' => $record->id,
                        'batch_id' => $data['batch_id'],
                        'session_start_date' => $data['session_start_date'],
                        'session_end_date' => $data['session_end_date'],
                        'batch_status' => 1,
                                                          ]);
                    $recoveries = $data['recoveries'];
                    foreach($recoveries as $recovery) {
                        Recovery::create([
                            'batch_student_id' => $batch_student->id,
                            'batch_id' => $data['batch_id'],
                            'student_id' => $record->id,
                            'amount' => $recovery['amount'],
                            'due_date' => $recovery['due_date'],
                            'is_paid' => 0,
                            'course_id' => $batch_student->batch->course_id,
                                         ]);
                    }

                    $iterator = 1;
                    $total_installments = count($batch_student->recoveries);
                    foreach ($batch_student->recoveries as $recovery) {
                        $recovery->meta = [
                            "installment_number" => $iterator
                        ];
                        $recovery->save();

                        $iterator++;
                    }

                    Notification::make()
                        ->title('Batch Added Successfully')
                        ->success()
                        ->send();
                })
            ];
        }

        protected function isTablePaginationEnabled(): bool
        {
            return false;
        }

        public function render()
        {
            return view('livewire.admin.filament.student.student-edit');
        }

        protected function courseForBatch(int|string|null $batchId): ?Course
        {
            if (blank($batchId)) {
                return null;
            }

            return Batch::query()->with('course')->find($batchId)?->course;
        }

        protected function feeRulesHint(?Course $course): ?string
        {
            if (! $course) {
                return null;
            }

            $rules = array_filter([
                $course->allowsInstallments() ? null : 'single payment only (no installments)',
                $course->allowsDiscount() ? null : 'no discount: installments must total Rs '.number_format((float) $course->price),
            ]);

            return $rules === [] ? null : 'Course fee rules: '.implode('; ', $rules).'.';
        }
    }
