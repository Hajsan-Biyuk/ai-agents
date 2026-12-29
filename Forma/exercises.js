// Упражнения по слотам (паттерн движения). Фото: free-exercise-db (Unlicense, public domain).
// Строка: [id, название, мин. уровень 0–2, флаги риска].
// Флаги: b — поясница/осевая нагрузка, k — колени, s — плечи, w — тяжело весом тела.
// При 50+ или ИМТ ≥ 30 убираем b и w; ограничения из анкеты убирают свои флаги.
// Порядок = приоритет: первое подходящее — по умолчанию, остальные — замены.
export const SLOTS = {
  squat: {
    m: 'Ноги',
    base: 1,
    lower: 1,
    list: [
      ['Barbell_Squat', 'Присед со штангой', 1, 'bk'],
      ['Hack_Squat', 'Гакк-присед в тренажёре', 0, 'k'],
      ['Leg_Press', 'Жим ногами', 0, ''],
      ['Smith_Machine_Squat', 'Присед в Смите', 0, 'bk'],
      ['Goblet_Squat', 'Гоблет-присед с гирей', 0, 'k'],
      ['Front_Barbell_Squat', 'Фронтальный присед', 2, 'bk'],
    ],
  },
  hinge: {
    m: 'Задняя цепь',
    base: 1,
    lower: 1,
    list: [
      ['Romanian_Deadlift', 'Румынская тяга со штангой', 1, 'b'],
      ['Barbell_Deadlift', 'Становая тяга', 2, 'b'],
      ['Stiff-Legged_Dumbbell_Deadlift', 'Румынская тяга с гантелями', 0, 'b'],
      ['Hyperextensions_Back_Extensions', 'Гиперэкстензия', 0, ''],
      ['Pull_Through', 'Протяжка с нижнего блока', 0, ''],
    ],
  },
  lunge: {
    m: 'Ноги · ягодицы',
    base: 1,
    lower: 1,
    list: [
      ['Dumbbell_Lunges', 'Выпады с гантелями', 0, 'k'],
      ['Split_Squat_with_Dumbbells', 'Сплит-присед с гантелями', 0, 'k'],
      ['Barbell_Walking_Lunge', 'Выпады со штангой в ходьбе', 1, 'bk'],
      ['Smith_Single-Leg_Split_Squat', 'Сплит-присед в Смите', 0, 'k'],
      ['Dumbbell_Step_Ups', 'Заступы на куб с гантелями', 0, 'k'],
      ['Front_Box_Jump', 'Прыжки на куб с весом', 1, 'kw'],
    ],
  },
  legext: {
    m: 'Квадрицепс',
    list: [
      ['Leg_Extensions', 'Разгибание ног в тренажёре', 0, 'k'],
      ['Single-Leg_Leg_Extension', 'Разгибание одной ногой', 0, 'k'],
    ],
  },
  hamcurl: {
    m: 'Бицепс бедра',
    list: [
      ['Lying_Leg_Curls', 'Сгибание ног лёжа', 0, ''],
      ['Seated_Leg_Curl', 'Сгибание ног сидя', 0, ''],
      ['Standing_Leg_Curl', 'Сгибание ноги стоя', 0, ''],
    ],
  },
  calf: {
    m: 'Икры',
    list: [
      ['Standing_Calf_Raises', 'Подъём на носки стоя', 0, 'b'],
      ['Seated_Calf_Raise', 'Подъём на носки сидя', 0, ''],
      ['Calf_Press_On_The_Leg_Press_Machine', 'Икры в жиме ногами', 0, ''],
    ],
  },
  glute: {
    m: 'Ягодицы',
    list: [
      ['Barbell_Hip_Thrust', 'Ягодичный мост со штангой', 0, ''],
      ['Thigh_Abductor', 'Разведение ног в тренажёре', 0, ''],
      ['One-Legged_Cable_Kickback', 'Отведение ноги назад на блоке', 0, ''],
      ['Barbell_Glute_Bridge', 'Ягодичный мостик с пола', 0, ''],
    ],
  },
  hpush: {
    m: 'Грудь',
    base: 1,
    list: [
      ['Barbell_Bench_Press_-_Medium_Grip', 'Жим штанги лёжа', 1, 's'],
      ['Dumbbell_Bench_Press', 'Жим гантелей лёжа', 0, ''],
      ['Machine_Bench_Press', 'Жим от груди в тренажёре', 0, ''],
      ['Smith_Machine_Bench_Press', 'Жим лёжа в Смите', 0, 's'],
      ['Parallel_Bar_Dip', 'Отжимания на брусьях', 1, 'sw'],
    ],
  },
  incline: {
    m: 'Верх груди',
    base: 1,
    list: [
      ['Barbell_Incline_Bench_Press_-_Medium_Grip', 'Жим штанги на наклонной', 1, 's'],
      ['Incline_Dumbbell_Press', 'Жим гантелей на наклонной', 0, ''],
      ['Leverage_Incline_Chest_Press', 'Наклонный жим в тренажёре', 0, ''],
      ['Smith_Machine_Incline_Bench_Press', 'Наклонный жим в Смите', 0, 's'],
    ],
  },
  vpush: {
    m: 'Плечи',
    base: 1,
    list: [
      ['Standing_Military_Press', 'Армейский жим стоя', 1, 'bs'],
      ['Dumbbell_Shoulder_Press', 'Жим гантелей сидя', 0, 's'],
      ['Machine_Shoulder_Military_Press', 'Жим на плечи в тренажёре', 0, 's'],
      ['Arnold_Dumbbell_Press', 'Жим Арнольда', 1, 's'],
    ],
  },
  chestiso: {
    m: 'Грудь',
    list: [
      ['Butterfly', 'Бабочка (пек-дек)', 0, ''],
      ['Cable_Crossover', 'Сведение в кроссовере', 0, ''],
      ['Dumbbell_Flyes', 'Разводка гантелей лёжа', 0, 's'],
      ['Incline_Dumbbell_Flyes', 'Разводка на наклонной', 0, 's'],
    ],
  },
  vpull: {
    m: 'Широчайшие',
    base: 1,
    list: [
      ['Pullups', 'Подтягивания', 2, 'w'],
      ['Wide-Grip_Lat_Pulldown', 'Тяга верхнего блока широким хватом', 0, ''],
      ['Close-Grip_Front_Lat_Pulldown', 'Тяга верхнего блока узким хватом', 0, ''],
      ['Chin-Up', 'Подтягивания обратным хватом', 2, 'w'],
      ['Underhand_Cable_Pulldowns', 'Тяга верхнего блока обратным хватом', 0, ''],
      ['Leverage_High_Row', 'Тяга сверху в рычажном тренажёре', 0, ''],
    ],
  },
  hpull: {
    m: 'Спина',
    base: 1,
    list: [
      ['Bent_Over_Barbell_Row', 'Тяга штанги в наклоне', 1, 'b'],
      ['Seated_Cable_Rows', 'Тяга нижнего блока', 0, ''],
      ['One-Arm_Dumbbell_Row', 'Тяга гантели одной рукой', 0, ''],
      ['T-Bar_Row_with_Handle', 'Т-тяга', 1, 'b'],
      ['Leverage_Iso_Row', 'Тяга в рычажном тренажёре', 0, ''],
    ],
  },
  lateral: {
    m: 'Средняя дельта',
    list: [
      ['Side_Lateral_Raise', 'Махи гантелями в стороны', 0, ''],
      ['Cable_Seated_Lateral_Raise', 'Махи в стороны на блоке', 0, ''],
      ['One-Arm_Incline_Lateral_Raise', 'Мах одной рукой лёжа на наклонной', 1, ''],
    ],
  },
  reardelt: {
    m: 'Задняя дельта',
    list: [
      ['Reverse_Machine_Flyes', 'Обратная бабочка', 0, ''],
      ['Face_Pull', 'Тяга каната к лицу', 0, ''],
      ['Seated_Bent-Over_Rear_Delt_Raise', 'Махи в наклоне сидя', 0, ''],
    ],
  },
  biceps: {
    m: 'Бицепс',
    list: [
      ['Barbell_Curl', 'Подъём штанги на бицепс', 0, ''],
      ['Dumbbell_Alternate_Bicep_Curl', 'Попеременные сгибания с гантелями', 0, ''],
      ['Hammer_Curls', 'Молотки', 0, ''],
      ['Preacher_Curl', 'Сгибания на скамье Скотта', 0, ''],
      ['Standing_Biceps_Cable_Curl', 'Сгибания на нижнем блоке', 0, ''],
    ],
  },
  triceps: {
    m: 'Трицепс',
    list: [
      ['Triceps_Pushdown_-_Rope_Attachment', 'Разгибания на блоке с канатом', 0, ''],
      ['EZ-Bar_Skullcrusher', 'Французский жим EZ-грифа лёжа', 0, ''],
      ['Cable_Rope_Overhead_Triceps_Extension', 'Разгибания из-за головы на блоке', 0, ''],
      ['Seated_Triceps_Press', 'Французский жим с гантелью сидя', 0, 's'],
      ['Close-Grip_Barbell_Bench_Press', 'Жим лёжа узким хватом', 1, 's'],
      ['Bench_Dips', 'Обратные отжимания от скамьи', 0, 's'],
    ],
  },
  core: {
    m: 'Пресс',
    list: [
      ['Cable_Crunch', 'Скручивания на блоке', 0, ''],
      ['Reverse_Crunch', 'Обратные скручивания', 0, ''],
      ['Hanging_Leg_Raise', 'Подъём ног в висе', 2, 'w'],
      ['Flat_Bench_Lying_Leg_Raise', 'Подъём ног лёжа на скамье', 0, 'b'],
      ['Crunches', 'Скручивания на полу', 0, ''],
    ],
  },
  cardio: {
    m: 'Кардио',
    list: [
      ['Walking_Treadmill', 'Ходьба в горку на дорожке', 0, ''],
      ['Bicycling_Stationary', 'Велотренажёр', 0, ''],
      ['Elliptical_Trainer', 'Эллипс', 0, ''],
      ['Rowing_Stationary', 'Гребной тренажёр', 1, 'b'],
    ],
  },
};
