<?php

namespace App\Controller\Api;

use FOS\RestBundle\Controller\FOSRestController;
use FOS\RestBundle\Controller\Annotations as Rest;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use FOS\RestBundle\View\View;
use App\Entity\Article;

class BlogController extends FOSRestController
{
    /**
     * Get one article from db
     *
     * @param  $id
     * @return View
     *
     * @Rest\Get("/article/{id}")
     */
    public function getArticle(int $id): View
    {
        $article = $this->getDoctrine()
            ->getRepository(Article::class)
            ->findOneById($id);

        if (empty($article)) {
            throw $this->createNotFoundException(sprintf('This article with id "%d" not found!', $id));
        }

        return $this->view($article, Response::HTTP_OK);
    }

    /**
     * Get all articles from db
     *
     * @return View
     *
     * @Rest\Get("/articles")
     */

    public function getAllArticle(): View
    {
        $articles = $this->getDoctrine()
            ->getRepository(Article::class)
            ->findAll();

        return $this->view($articles, Response::HTTP_OK);
    }

    /**
     * Post new article in db
     *
     * @param $request
     * @param $validator
     * @return View
     *
     * @Rest\Post("/article")
     */

    public function createArticle(Request $request, ValidatorInterface $validator): View
    {
        $article = new Article();
        $this->setFields($article, $request);

        $errors = $validator->validate($article);
        if (count($errors) > 0) {
            return $this->view($errors, Response::HTTP_BAD_REQUEST);
        }

        $em = $this->getDoctrine()->getManager();
        $em->persist($article);
        $em->flush();

        return $this->view($article, Response::HTTP_CREATED);
    }

    /**
     * Update article
     *
     * @param $id
     * @param $request
     * @param $validator
     * @return View
     *
     * @Rest\Patch("/article/{id}")
     */
    public function patchArticle(int $id, Request $request, ValidatorInterface $validator): View
    {
        $article = $this->getDoctrine()
            ->getRepository(Article::class)
            ->findOneById($id);

        if (empty($article)) {
            throw $this->createNotFoundException(sprintf('This article with id "%d" not found!', $id));
        }

        $this->setFields($article, $request);

        $errors = $validator->validate($article);
        if (count($errors) > 0) {
            return $this->view($errors, Response::HTTP_BAD_REQUEST);
        }

        $em = $this->getDoctrine()->getManager();
        $em->flush();

        return $this->view($article, Response::HTTP_OK);
    }

    /**
     * Delete article from db
     *
     * @param int $id
     * @return View
     *
     * @Rest\Delete("/article/{id}")
     */

    public function deleteArticle(int $id): View
    {
        $article = $this->getDoctrine()
            ->getRepository(Article::class)
            ->findOneById($id);

        if (empty($article)) {
            throw $this->createNotFoundException(sprintf('This article with id "%d" not found!', $id));
        }

        $em = $this->getDoctrine()->getManager();
        $em->remove($article);
        $em->flush();

        return $this->view([],Response::HTTP_NO_CONTENT);
    }

    /**
     * Copy the sent fields to the article. Fields that weren't sent keep their value.
     */
    private function setFields(Article $article, Request $request): void
    {
        foreach (['name', 'text', 'author'] as $field) {
            if (!$request->request->has($field)) {
                continue;
            }

            $value = $request->request->get($field);
            if (null !== $value && !is_scalar($value)) {
                throw new BadRequestHttpException(sprintf('"%s" must be a string.', $field));
            }

            $article->{'set'.ucfirst($field)}($value);
        }
    }

}