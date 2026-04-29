<?php

namespace app\controllers;

use Yii;
use yii\filters\auth\HttpBearerAuth;
use yii\rest\Controller;
use yii\web\BadRequestHttpException;
use app\models\User;
use app\models\Tool;
use app\models\LoginForm;

/**
 * REST API с авторизацией по Bearer access_token.
 *
 * POST /api/login   body: { "email": "...", "password": "..." }
 *   => { "access_token": "..." }
 * GET  /api/tools   Header: Authorization: Bearer <token>
 */
class ApiController extends Controller
{
    public $enableCsrfValidation = false;

    public function behaviors(): array
    {
        $behaviors = parent::behaviors();
        $behaviors['authenticator'] = [
            'class'    => HttpBearerAuth::class,
            'except'   => ['login'],
        ];
        return $behaviors;
    }

    public function actionLogin()
    {
        $req = Yii::$app->request;
        $email = $req->post('email') ?? $req->getBodyParam('email');
        $pass  = $req->post('password') ?? $req->getBodyParam('password');
        if (!$email || !$pass) throw new BadRequestHttpException('email и password обязательны');

        $user = User::findByEmail($email);
        if (!$user || !$user->validatePassword($pass)) {
            Yii::$app->response->statusCode = 401;
            return ['error' => 'Неверные учётные данные'];
        }
        return [
            'access_token' => $user->access_token,
            'user' => [
                'id' => $user->id, 'name' => $user->name, 'role' => $user->role,
            ],
        ];
    }

    public function actionTools()
    {
        return Tool::find()
            ->select(['id', 'name', 'code', 'status', 'category_id', 'workshop_id'])
            ->asArray()
            ->all();
    }
}
