<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * @property int         $id
 * @property string      $name
 * @property string      $email
 * @property string      $password_hash
 * @property string      $access_token
 * @property string      $auth_key
 * @property string      $role
 * @property int|null    $workshop_id
 * @property string|null $created_at
 *
 * @property Workshop    $workshop
 * @property ToolUsage[] $usages
 */
class User extends ActiveRecord implements IdentityInterface
{
    const ROLE_ADMIN  = 'admin';
    const ROLE_MASTER = 'master';
    const ROLE_WORKER = 'worker';

    public $password;          
    public $password_repeat;

    public static function tableName(): string
    {
        return 'user';
    }

    public function rules(): array
    {
        return [
            [['name', 'email', 'role'], 'required'],
            [['name'], 'string', 'max' => 150],
            [['email'], 'email'],
            [['email'], 'unique'],
            [['role'], 'in', 'range' => [self::ROLE_ADMIN, self::ROLE_MASTER, self::ROLE_WORKER]],
            [['workshop_id'], 'integer'],
            [['workshop_id'], 'exist', 'targetClass' => Workshop::class, 'targetAttribute' => 'id'],
            [['password', 'password_repeat'], 'string', 'min' => 6, 'max' => 64],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password'],
            [['password'], 'required', 'on' => 'create'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id'           => 'ID',
            'name'         => 'ФИО',
            'email'        => 'Email',
            'password'     => 'Пароль',
            'password_repeat' => 'Повтор пароля',
            'role'         => 'Роль',
            'workshop_id'  => 'Цех',
            'access_token' => 'Токен доступа',
            'created_at'   => 'Создан',
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) return false;
        if (!empty($this->password)) {
            $this->password_hash = Yii::$app->security->generatePasswordHash($this->password);
        }
        if ($insert) {
            if (empty($this->auth_key))     $this->auth_key = Yii::$app->security->generateRandomString(32);
            if (empty($this->access_token)) $this->access_token = Yii::$app->security->generateRandomString(64);
        }
        return true;
    }

    // ---------- Relations ----------
    public function getWorkshop() { return $this->hasOne(Workshop::class, ['id' => 'workshop_id']); }
    public function getUsages()   { return $this->hasMany(ToolUsage::class, ['user_id' => 'id']); }

    // ---------- IdentityInterface ----------
    public static function findIdentity($id) { return static::findOne($id); }

    public static function findIdentityByAccessToken($token, $type = null)
    {
        return static::findOne(['access_token' => $token]);
    }

    public static function findByEmail(string $email): ?self
    {
        return static::findOne(['email' => $email]);
    }

    public function getId()            { return $this->id; }
    public function getAuthKey()       { return $this->auth_key; }
    public function validateAuthKey($authKey) { return $this->auth_key === $authKey; }

    public function validatePassword(string $password): bool
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    public function regenerateAccessToken(): void
    {
        $this->access_token = Yii::$app->security->generateRandomString(64);
        $this->save(false, ['access_token']);
    }

    // ---------- Helpers ----------
    public function isAdmin(): bool  { return $this->role === self::ROLE_ADMIN; }
    public function isMaster(): bool { return $this->role === self::ROLE_MASTER; }
    public function isWorker(): bool { return $this->role === self::ROLE_WORKER; }

    /**
     * Ограничение выборки по цеху:
     *  - admin  → null   (без ограничений)
     *  - master → int    (его workshop_id)
     *  - worker → int|0  (его workshop_id, иначе 0)
     */
    public function getWorkshopScope(): ?int
    {
        if ($this->isAdmin()) return null;
        return (int) ($this->workshop_id ?? 0);
    }

    /** true, если инструмент входит в область видимости пользователя */
    public function canAccessTool(\app\models\Tool $tool): bool
    {
        $scope = $this->getWorkshopScope();
        return $scope === null || (int) $tool->workshop_id === $scope;
    }

    public static function roleList(): array
    {
        return [
            self::ROLE_ADMIN  => 'Администратор',
            self::ROLE_MASTER => 'Мастер',
            self::ROLE_WORKER => 'Рабочий',
        ];
    }

    public function getRoleLabel(): string
    {
        return self::roleList()[$this->role] ?? $this->role;
    }

    public function beforeDelete()
    {
        if (ToolUsage::find()
            ->andWhere(['user_id' => $this->id])
            ->andWhere(['returned_at' => null]) 
            ->exists()
        ) {
            $this->addError('id', 'Нельзя удалить пользователя, пока у него есть невозвращённые инструменты.');
            return false;
        }
        return parent::beforeDelete();
    }
}
