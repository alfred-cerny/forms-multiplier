<?php

use Nette\Application\UI\Form;
use Nette\Forms\Controls\SubmitButton;
use Contributte\FormMultiplier\Submitter;

class CreateButtonTest extends \Codeception\TestCase\Test
{

	use TTest;

	public function testSendCreate()
	{
		$response = $this->services->form->createRequest(
			MultiplierBuilder::create()
				->addCreateButton()
				->createForm()
		)->setPost([
			'm' => [
				['bar' => ''],
				['bar' => ''],
				'multiplier_creator' => '',
			],
		])->send();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input[name="m[0][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[1][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[2][bar]"]');
	}

	public function testSendCreateOverMaxCopies()
	{
		$response = $this->services->form->createRequest(
			MultiplierBuilder::create(2, 2)
				->addCreateButton()
				->createForm()
		)->setPost([
			'm' => [
				['bar' => ''],
				['bar' => ''],
				'multiplier_creator' => '',
			],
		])->send();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input[name="m[0][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[1][bar]"]');
		$this->assertDomNotHas($dom, 'input[name="m[2][bar]"]');
	}

	public function testSendCreateButtonWith5Copies()
	{
		$factory = MultiplierBuilder::create()
			->addCreateButton(5)
			->addCreateButton()
			->addRemoveButton();

		$response = $this->services->form->createRequest($factory->createForm())->setPost([
			'm' => [
				['bar' => ''],
				'multiplier_creator5' => '',
			],
		])->send();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input[name="m[0][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[1][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[2][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[3][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[4][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[5][bar]"]');
		$this->assertDomNotHas($dom, 'input[name="m[6][bar]"]');
	}

	public function testCallback()
	{
		$factory = MultiplierBuilder::create()
			->setMinCopies(1)
			->addRemoveButton(function (SubmitButton $submitter) {
				$submitter->setHtmlAttribute('class', 'delete-btn');
			})
			->addCreateButton(5, function (Submitter $submitter) {
				$submitter->setHtmlAttribute('class', 'add-btn');
			});

		$response = $this->services->form->createRequest($factory->createForm())->setPost([
			'm' => [
				['bar' => ''],
				['bar' => ''],
			],
		])->send();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input.delete-btn');
		$this->assertDomHas($dom, 'input.add-btn');
	}

	public function testFormEvents()
	{
		$factory = MultiplierBuilder::create(2)
			->setMinCopies(1)
			->addRemoveButton(function (SubmitButton $submitter) {
				$submitter->setHtmlAttribute('class', 'delete-btn');
			})
			->addCreateButton(5, function (Submitter $submitter) {
				$submitter->setHtmlAttribute('class', 'add-btn');
			});

		$called = false;
		$factory->formModifier(function ($form) use (&$called) {
			$form->onSuccess[] = $form->onError[] = $form->onSubmit[] = function () use (&$called) {
				$called = true;
			};
		});

		$req = $this->services->form->createRequest($factory->createForm());
		$response = $req->setPost([
			'm' => [
				['bar' => ''],
				'multiplier_creator' => '',
			],
		])->send();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input[name="m[0][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[1][bar]"]');
		$this->assertTrue($called);
	}

	/**
	 * The multiplier is already created (2 of max 4 copies) and then gets its values set
	 * (e.g. restoring a saved step in a wizard). The recreated copies must replace the old ones
	 * in the copy counter, otherwise the create button disappears below the limit.
	 */
	public function testSetValuesDoesNotCountCopiesTwice()
	{
		$response = $this->services->form->createRequest(
			MultiplierBuilder::create(2, 4)
				->addCreateButton()
				->addRemoveButton()
				->createForm()
		)->modifyForm(function (Form $form) {
			$form['m']->createCopies();
			$form['m']->setValues([
				['bar' => 'foo'],
				['bar' => 'foo2'],
			]);
		})->render();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input[name="m[0][bar]"][value="foo"]');
		$this->assertDomHas($dom, 'input[name="m[1][bar]"][value="foo2"]');
		$this->assertDomNotHas($dom, 'input[name="m[2][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[multiplier_creator]"]');
	}

	public function testSetValuesRepeatedlyKeepsCreateButton()
	{
		$response = $this->services->form->createRequest(
			MultiplierBuilder::create(2, 4)
				->addCreateButton()
				->createForm()
		)->modifyForm(function (Form $form) {
			$form['m']->createCopies();

			for ($i = 0; $i < 3; $i++) {
				$form['m']->setValues([
					['bar' => 'foo'],
					['bar' => 'foo2'],
				]);
			}
		})->render();

		$this->assertDomHas($response->toDomQuery(), 'input[name="m[multiplier_creator]"]');
	}

	public function testSetValuesToMaxCopiesHidesCreateButton()
	{
		$response = $this->services->form->createRequest(
			MultiplierBuilder::create(1, 2)
				->addCreateButton()
				->createForm()
		)->modifyForm(function (Form $form) {
			$form['m']->createCopies();
			$form['m']->setValues([
				['bar' => 'foo'],
				['bar' => 'foo2'],
			]);
		})->render();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input[name="m[0][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[1][bar]"]');
		$this->assertDomNotHas($dom, 'input[name="m[multiplier_creator]"]');
	}

	/**
	 * The multiplier is full, so the create button is not attached.
	 * Setting values must not fail on detaching it.
	 */
	public function testSetValuesWhenCreateButtonIsNotAttached()
	{
		$response = $this->services->form->createRequest(
			MultiplierBuilder::create(2, 2)
				->addCreateButton()
				->createForm()
		)->modifyForm(function (Form $form) {
			$form['m']->createCopies();
			$this->assertCount(0, $form['m']->getCreateButtons());

			$form['m']->setValues([
				['bar' => 'foo'],
				['bar' => 'foo2'],
			]);
			$this->assertCount(0, $form['m']->getCreateButtons());

			// Shrinking below the limit brings the create button back
			$form['m']->setValues([
				['bar' => 'foo'],
			]);
			$this->assertCount(1, $form['m']->getCreateButtons());
		})->render();

		$dom = $response->toDomQuery();

		$this->assertDomHas($dom, 'input[name="m[0][bar]"][value="foo"]');
		$this->assertDomNotHas($dom, 'input[name="m[1][bar]"]');
		$this->assertDomHas($dom, 'input[name="m[multiplier_creator]"]');
	}

}
